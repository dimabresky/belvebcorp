<?php

namespace Belveb\Auth;

use Bitrix\Main\UserConsent\Consent;

final class Login
{
    private static bool $allowBitrixLogin = false;

    /**
     * @param list<int|string> $agreementIds
     */
    public static function attempt(string $login, string $password, array $agreementIds, string $backurl = '/', bool $gate = false): string
    {
        $login = trim($login);
        $chosen = self::accepted($gate, Consents::ids(), $agreementIds);
        if ($chosen === null) {
            self::log('consents');
            throw new AuthException('failed');
        }
        if ($login === '' || $password === '' || mb_strlen($login) > 255) {
            self::log('empty');
            throw new AuthException('failed');
        }
        if (self::locked()) {
            self::log('locked');
            throw new AuthException('failed');
        }

        $bitrix = self::bitrixMode();
        if ($bitrix) {
            $userId = self::bitrixUser($login, $password);
        } else {
            try {
                Directory::check($login, $password);
            } catch (AuthException $exception) {
                self::miss();
                self::log($exception->error);
                throw new AuthException('failed');
            }
            $userId = Account::idByLogin($login);
        }
        if ($userId < 1) {
            if ($bitrix) {
                self::logout();
            }
            self::miss();
            self::log($bitrix ? 'login' : 'user');
            throw new AuthException('failed');
        }
        if (!self::record($userId, $chosen) || !self::keepGate($userId, $gate)) {
            if ($bitrix) {
                self::logout();
            }
            self::miss();
            self::log('consent');
            throw new AuthException('failed');
        }
        if ($bitrix) {
            return self::backUrl($backurl);
        }

        global $USER;
        $signed = is_object($USER) && $USER->Authorize($userId);
        if ($signed !== true) {
            self::miss();
            self::log('authorize');
            throw new AuthException('failed');
        }

        return self::backUrl($backurl);
    }

    /**
     * The personal-data checkbox is not an agreement. With it off, no agreement is stored.
     *
     * @param list<int|string> $active
     * @param list<int|string> $posted
     * @return list<int>|null
     */
    public static function accepted(bool $gate, array $active, array $posted): ?array
    {
        if ($gate !== true) {
            return [];
        }

        return Consents::chosen($active, $posted);
    }

    /**
     * shortcut: admin keeps the Bitrix password; public Login is refused except this component's bitrix-mode call
     *
     * @param array<string, mixed> $fields
     */
    public static function onBeforeUserLogin(array &$fields): bool
    {
        if (self::$allowBitrixLogin) {
            return true;
        }

        return defined('ADMIN_SECTION') && ADMIN_SECTION === true;
    }

    private static function bitrixMode(): bool
    {
        return defined('BELVEB_AUTH_MODE') && BELVEB_AUTH_MODE === 'bitrix';
    }

    private static function bitrixUser(string $login, string $password): int
    {
        global $USER;

        self::$allowBitrixLogin = true;
        try {
            $signed = is_object($USER) && $USER->Login($login, $password, 'N') === true;
        } finally {
            self::$allowBitrixLogin = false;
        }
        if ($signed !== true) {
            return 0;
        }

        return (int) $USER->GetID();
    }

    private static function logout(): void
    {
        global $USER;

        if (is_object($USER) && $USER->IsAuthorized() === true) {
            $USER->Logout();
        }
    }

    public static function backUrl(string $url): string
    {
        $url = trim($url);
        if (
            $url === ''
            || $url[0] !== '/'
            || str_starts_with($url, '//')
            || str_contains($url, '\\')
            || str_contains($url, "\n")
            || str_contains($url, "\r")
        ) {
            return '/';
        }

        return $url;
    }

    /**
     * @param list<int> $ids
     */
    private static function record(int $userId, array $ids): bool
    {
        foreach ($ids as $id) {
            if (is_array(Consent::getByContext($id, null, null, ['USER_ID' => $userId]))) {
                continue;
            }
            $saved = Consent::addByContext($id, null, null, [
                'USER_ID' => $userId,
                'URL' => '/auth/',
            ]);
            if ($saved === null) {
                return false;
            }
        }

        return true;
    }

    private static function keepGate(int $userId, bool $gate): bool
    {
        return \CUserOptions::SetOption('belveb.auth', 'gate', $gate ? 'Y' : 'N', false, $userId) === true;
    }

    /**
     * shortcut: counts failed tries in this PHP session, a new session starts the window over
     */
    private static function locked(): bool
    {
        return self::bucket()['n'] >= 8;
    }

    private static function miss(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $bucket = self::bucket();
        $bucket['n']++;
        $_SESSION['belveb_auth_attempts'] = $bucket;
    }

    /**
     * @return array{n: int, until: int}
     */
    private static function bucket(): array
    {
        $now = time();
        $stored = $_SESSION['belveb_auth_attempts'] ?? null;
        if (
            session_status() !== PHP_SESSION_ACTIVE
            || !is_array($stored)
            || (int) ($stored['until'] ?? 0) < $now
        ) {
            return ['n' => 0, 'until' => $now + 900];
        }

        return ['n' => (int) $stored['n'], 'until' => (int) $stored['until']];
    }

    private static function log(string $code): void
    {
        \Belveb\UploadLog::write('ad_logs', $code);
    }
}
