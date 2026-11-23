<?php

namespace Belveb\Auth;

final class Login
{
    /**
     * @param list<int|string> $agreementIds
     */
    public static function attempt(string $login, string $password, array $agreementIds, string $backurl = '/'): string
    {
        $login = trim($login);
        if (!Consents::same(Consents::ids(), $agreementIds)) {
            self::log('consents');
            throw new AuthException('failed');
        }
        if ($login === '' || $password === '' || mb_strlen($login) > 255) {
            self::log('empty');
            throw new AuthException('failed');
        }
        // shortcut: no AD call when the site user is missing, hides whether the account exists in AD
        $userId = Account::idByLogin($login);
        if ($userId < 1) {
            self::log('user');
            throw new AuthException('failed');
        }
        try {
            Directory::check($login, $password);
        } catch (AuthException $exception) {
            self::log($exception->error);
            throw new AuthException('failed');
        }

        global $USER;
        $signed = is_object($USER) && $USER->Authorize($userId);
        if ($signed !== true) {
            self::log('authorize');
            throw new AuthException('failed');
        }

        return self::backUrl($backurl);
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

    private static function log(string $code): void
    {
        \AddMessage2Log($code, 'belveb.auth');
    }
}
