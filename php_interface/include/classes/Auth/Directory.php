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
     * Service bind, then bind as the found account. Empty password never reaches LDAP.
     */
    public static function check(string $login, string $password): void
    {
        if ($password === '' || !function_exists('ldap_connect')) {
            throw new AuthException($password === '' ? 'rejected' : 'unavailable');
        }
        $config = Settings::connection();
        if ($config === null || !in_array($config['tls'], ['', 'starttls', 'ldaps'], true)) {
            throw new AuthException('unavailable');
        }

        $scheme = $config['tls'] === 'ldaps' ? 'ldaps' : 'ldap';
        $link = @ldap_connect($scheme . '://' . $config['host'] . ':' . $config['port']);
        if ($link === false) {
            throw new AuthException('unavailable');
        }
        ldap_set_option($link, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($link, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($link, LDAP_OPT_NETWORK_TIMEOUT, 5);

        try {
            if ($config['tls'] === 'starttls' && !@ldap_start_tls($link)) {
                throw new AuthException('unavailable');
            }
            if (!@ldap_bind($link, $config['bindDn'], $config['password'])) {
                throw new AuthException('unavailable');
            }
            $search = @ldap_search(
                $link,
                $config['baseDn'],
                self::filter($config['attribute'], $login),
                ['dn'],
                0,
                2
            );
            $entries = $search !== false ? ldap_get_entries($link, $search) : false;
            $dn = is_array($entries) && (int) ($entries['count'] ?? 0) === 1
                ? (string) ($entries[0]['dn'] ?? '')
                : '';
            if ($dn === '' || !@ldap_bind($link, $dn, $password)) {
                throw new AuthException('rejected');
            }
        } finally {
            ldap_unbind($link);
        }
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
