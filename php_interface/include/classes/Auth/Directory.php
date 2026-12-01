<?php

namespace Belveb\Auth;

final class Directory
{
    public static function attribute(string $name): bool
    {
        return preg_match('/^[A-Za-z][A-Za-z0-9-]{0,63}$/', $name) === 1;
    }

    public static function filter(string $attribute, string $value): string
    {
        if (!self::attribute($attribute)) {
            throw new AuthException('unavailable');
        }

        return '(' . $attribute . '=' . self::escape($value) . ')';
    }

    /**
     * Service bind, then bind as the found account.
     * An empty user password and an empty service password never reach LDAP.
     */
    public static function check(string $login, string $password): void
    {
        if ($password === '') {
            throw new AuthException('rejected', LdapDiag::plain('user_bind', 'BELVEB_AUTH_STEP_USER_PASSWORD'));
        }
        $prepared = self::prepare();
        if ($prepared['config'] === null) {
            $phrase = $prepared['problem'] === 'bind_password'
                ? 'BELVEB_AUTH_STEP_BIND_PASSWORD'
                : 'BELVEB_AUTH_STEP_CONFIG';
            throw new AuthException('unavailable', LdapDiag::plain('config', $phrase));
        }
        if (!function_exists('ldap_connect')) {
            throw new AuthException('unavailable', LdapDiag::plain('no_ext'));
        }

        $config = $prepared['config'];
        $link = self::open($config);
        if ($link === false) {
            throw new AuthException('unavailable', LdapDiag::plain('connect'));
        }

        try {
            if ($config['tls'] === 'starttls' && !@ldap_start_tls($link)) {
                throw LdapDiag::fail($link, 'starttls', 'unavailable');
            }
            if (!@ldap_bind($link, $config['bindDn'], $config['password'])) {
                throw LdapDiag::fail($link, 'service_bind', 'unavailable');
            }
            $search = @ldap_search(
                $link,
                $config['baseDn'],
                self::filter($config['attribute'], $login),
                ['dn'],
                0,
                2
            );
            if ($search === false) {
                throw LdapDiag::fail($link, 'search', 'unavailable');
            }
            $entries = @ldap_get_entries($link, $search);
            if (!is_array($entries)) {
                throw LdapDiag::fail($link, 'search', 'unavailable');
            }
            $count = (int) ($entries['count'] ?? 0);
            if ($count < 1) {
                throw new AuthException('rejected', LdapDiag::plain('not_found'));
            }
            if ($count !== 1) {
                throw new AuthException('rejected', LdapDiag::plain('ambiguous'));
            }
            $dn = (string) ($entries[0]['dn'] ?? '');
            if ($dn === '') {
                throw new AuthException('rejected', LdapDiag::plain('not_found'));
            }
            if (!@ldap_bind($link, $dn, $password)) {
                throw LdapDiag::fail($link, 'user_bind', 'rejected');
            }
        } catch (AuthException $exception) {
            throw new AuthException(
                $exception->error,
                self::redact($exception->context, [$password, $config['password']])
            );
        } finally {
            ldap_unbind($link);
        }
    }

    /**
     * @return list<array{step: string, ok: bool, ms: int, text: string, errno: int, diag: string}>
     */
    public static function diagnose(string $login = '', string $password = ''): array
    {
        $login = trim($login);
        $rows = [];
        $config = null;
        $rows[] = self::timed('config', static function () use (&$config): array {
            $prepared = self::prepare();
            $config = $prepared['config'];
            if ($config === null) {
                $phrase = $prepared['problem'] === 'bind_password'
                    ? 'BELVEB_AUTH_STEP_BIND_PASSWORD'
                    : 'BELVEB_AUTH_STEP_CONFIG';

                return [false, LdapDiag::phrase($phrase), 0, ''];
            }
            $text = LdapDiag::phrase('BELVEB_AUTH_STEP_CONFIG_OK')
                . ': ' . $config['host'] . ':' . $config['port'];

            return [true, $text, 0, ''];
        });
        if ($config === null) {
            return self::withSiteUser($rows, $login, $password);
        }

        $rows[] = self::timed('tcp', static function () use ($config): array {
            $errno = 0;
            $errstr = '';
            $socket = @fsockopen($config['host'], (int) $config['port'], $errno, $errstr, 5);
            if ($socket === false) {
                return [false, LdapDiag::phrase('BELVEB_AUTH_STEP_TCP_FAIL'), (int) $errno, (string) $errstr];
            }
            fclose($socket);

            return [true, LdapDiag::phrase('BELVEB_AUTH_STEP_TCP_OK'), 0, ''];
        });
        if (self::lastOk($rows) !== true) {
            return self::withSiteUser($rows, $login, $password, $config['password']);
        }
        if (!function_exists('ldap_connect')) {
            $rows[] = self::instant('no_ext', false, LdapDiag::phrase('BELVEB_AUTH_STEP_NO_EXT'), 0, '');

            return self::withSiteUser($rows, $login, $password, $config['password']);
        }

        $link = self::open($config);
        if ($link === false) {
            $rows[] = self::instant('connect', false, LdapDiag::phrase('BELVEB_AUTH_STEP_CONNECT'), 0, '');

            return self::withSiteUser($rows, $login, $password, $config['password']);
        }

        try {
            $ok = true;
            if ($config['tls'] === 'starttls') {
                $rows[] = self::timed('starttls', static function () use ($link): array {
                    if (@ldap_start_tls($link)) {
                        return [true, LdapDiag::phrase('BELVEB_AUTH_STEP_STARTTLS_OK'), 0, ''];
                    }
                    $captured = LdapDiag::capture($link, 'starttls');

                    return [false, $captured['text'], $captured['errno'], $captured['diag']];
                });
                $ok = self::lastOk($rows);
            } else {
                $rows[] = self::instant('starttls', true, LdapDiag::phrase('BELVEB_AUTH_STEP_STARTTLS_SKIP'), 0, '');
            }
            if ($ok === true) {
                $rows[] = self::timed('service_bind', static function () use ($link, $config): array {
                    if (@ldap_bind($link, $config['bindDn'], $config['password'])) {
                        return [true, LdapDiag::phrase('BELVEB_AUTH_STEP_BIND_OK'), 0, ''];
                    }
                    $captured = LdapDiag::capture($link, 'service_bind');

                    return [false, $captured['text'], $captured['errno'], $captured['diag']];
                });
                $ok = self::lastOk($rows);
            }
            $dn = '';
            if ($ok === true && $login !== '') {
                $rows[] = self::timed('search', static function () use ($link, $config, $login, &$dn): array {
                    try {
                        $filter = self::filter($config['attribute'], $login);
                    } catch (AuthException) {
                        return [false, LdapDiag::phrase('BELVEB_AUTH_STEP_CONFIG'), 0, ''];
                    }
                    $search = @ldap_search($link, $config['baseDn'], $filter, ['dn'], 0, 2);
                    if ($search === false) {
                        $captured = LdapDiag::capture($link, 'search');

                        return [false, $captured['text'], $captured['errno'], $captured['diag']];
                    }
                    $entries = @ldap_get_entries($link, $search);
                    if (!is_array($entries)) {
                        $captured = LdapDiag::capture($link, 'search');

                        return [false, $captured['text'], $captured['errno'], $captured['diag']];
                    }
                    $count = (int) ($entries['count'] ?? 0);
                    if ($count < 1) {
                        return [false, LdapDiag::phrase('BELVEB_AUTH_STEP_NOT_FOUND'), 0, ''];
                    }
                    if ($count !== 1) {
                        return [false, LdapDiag::phrase('BELVEB_AUTH_STEP_AMBIGUOUS'), 0, ''];
                    }
                    $found = (string) ($entries[0]['dn'] ?? '');
                    if ($found === '') {
                        return [false, LdapDiag::phrase('BELVEB_AUTH_STEP_NOT_FOUND'), 0, ''];
                    }
                    $dn = $found;

                    return [true, LdapDiag::phrase('BELVEB_AUTH_STEP_SEARCH_OK') . ': ' . $found, 0, ''];
                });
                $ok = self::lastOk($rows);
            }
            if ($ok === true && $login !== '' && $password !== '' && $dn !== '') {
                $rows[] = self::timed('user_bind', static function () use ($link, $dn, $password): array {
                    if (@ldap_bind($link, $dn, $password)) {
                        return [true, LdapDiag::phrase('BELVEB_AUTH_STEP_USER_BIND_OK'), 0, ''];
                    }
                    $captured = LdapDiag::capture($link, 'user_bind');

                    return [false, $captured['text'], $captured['errno'], $captured['diag']];
                });
            }
        } finally {
            ldap_unbind($link);
        }

        return self::withSiteUser($rows, $login, $password, $config['password']);
    }

    /**
     * @return array{config: array{host: string, port: int, tls: string, baseDn: string, bindDn: string, password: string, attribute: string}|null, problem: string}
     */
    private static function prepare(): array
    {
        $config = Settings::connection();
        if ($config === null || !in_array($config['tls'], ['', 'starttls', 'ldaps'], true)) {
            return ['config' => null, 'problem' => 'config'];
        }
        if ($config['password'] === '') {
            return ['config' => null, 'problem' => 'bind_password'];
        }

        return ['config' => $config, 'problem' => ''];
    }

    /**
     * @param array{host: string, port: int, tls: string, baseDn: string, bindDn: string, password: string, attribute: string} $config
     * @return mixed
     */
    private static function open(array $config): mixed
    {
        $scheme = $config['tls'] === 'ldaps' ? 'ldaps' : 'ldap';
        $link = @ldap_connect($scheme . '://' . $config['host'] . ':' . $config['port']);
        if ($link === false) {
            return false;
        }
        ldap_set_option($link, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($link, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($link, LDAP_OPT_NETWORK_TIMEOUT, 5);

        return $link;
    }

    /**
     * @param callable(): array{0: bool, 1: string, 2: int, 3: string} $run
     * @return array{step: string, ok: bool, ms: int, text: string, errno: int, diag: string}
     */
    private static function timed(string $step, callable $run): array
    {
        $start = hrtime(true);
        $result = $run();

        return [
            'step' => $step,
            'ok' => $result[0],
            'ms' => (int) round((hrtime(true) - $start) / 1000000),
            'text' => $result[1],
            'errno' => $result[2],
            'diag' => $result[3],
        ];
    }

    /**
     * @return array{step: string, ok: bool, ms: int, text: string, errno: int, diag: string}
     */
    private static function instant(string $step, bool $ok, string $text, int $errno, string $diag): array
    {
        return [
            'step' => $step,
            'ok' => $ok,
            'ms' => 0,
            'text' => $text,
            'errno' => $errno,
            'diag' => $diag,
        ];
    }

    /**
     * @param list<array{step: string, ok: bool, ms: int, text: string, errno: int, diag: string}> $rows
     */
    private static function lastOk(array $rows): bool
    {
        $last = $rows[array_key_last($rows)] ?? null;

        return is_array($last) && $last['ok'] === true;
    }

    /**
     * @param array<string, mixed> $context
     * @param list<string> $secrets
     * @return array<string, mixed>
     */
    private static function redact(array $context, array $secrets): array
    {
        foreach (['error', 'diag', 'text', 'step', 'ad'] as $key) {
            if (!isset($context[$key]) || !is_string($context[$key])) {
                continue;
            }
            $context[$key] = self::hide($context[$key], $secrets);
        }

        return $context;
    }

    /**
     * @param list<string> $secrets
     */
    private static function hide(string $value, array $secrets): string
    {
        foreach ($secrets as $secret) {
            if ($secret !== '' && mb_strlen($secret) >= 8 && str_contains($value, $secret)) {
                $value = str_replace($secret, '***', $value);
            }
        }

        return $value;
    }

    /**
     * @param list<array{step: string, ok: bool, ms: int, text: string, errno: int, diag: string}> $rows
     * @return list<array{step: string, ok: bool, ms: int, text: string, errno: int, diag: string}>
     */
    private static function withSiteUser(array $rows, string $login, string $password = '', string $bind = ''): array
    {
        if ($login !== '') {
            $rows[] = self::timed('site_user', static function () use ($login): array {
                try {
                    $id = Account::idByLogin($login);
                } catch (\Throwable $exception) {
                    return [false, $exception->getMessage(), 0, ''];
                }
                if ($id < 1) {
                    return [false, LdapDiag::phrase('BELVEB_AUTH_STEP_NO_SITE_USER'), 0, ''];
                }

                return [true, LdapDiag::phrase('BELVEB_AUTH_STEP_SITE_USER_OK') . ': ' . $id, 0, ''];
            });
        }
        $secrets = [$password, $bind];
        foreach ($rows as $index => $row) {
            $row['text'] = self::hide((string) $row['text'], $secrets);
            $row['diag'] = self::hide((string) $row['diag'], $secrets);
            $rows[$index] = $row;
        }

        return $rows;
    }

    private static function escape(string $value): string
    {
        $escaped = preg_replace_callback(
            '/[\\\\\*\(\)\x00]/',
            static fn (array $match): string => '\\' . bin2hex($match[0]),
            $value
        );

        return is_string($escaped) ? $escaped : '';
    }
}
