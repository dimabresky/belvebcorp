<?php

namespace Belveb\Auth;

use Bitrix\Main\UserConsent\Consent;

final class Login
{
    /**
     * @param list<int|string> $agreementIds
     */
    public static function attempt(string $login, string $password, array $agreementIds, string $backurl = '/'): string
    {
        $login = trim($login);
        $active = Consents::ids();
        if (!Consents::same($active, $agreementIds)) {
            self::log('consents');
            throw new AuthException('failed');
        }
        if ($login === '' || $password === '' || mb_strlen($login) > 255) {
            self::log('empty');
            throw new AuthException('failed');
        }
        try {
            Directory::check($login, $password);
        } catch (AuthException $exception) {
            self::log($exception->error);
            throw new AuthException('failed');
        }
        $userId = Account::idByLogin($login);
        if ($userId < 1) {
            self::log('user');
            throw new AuthException('failed');
        }
        if (!self::record($userId, $active)) {
            self::log('consent');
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

    /**
     * shortcut: admin keeps the Bitrix password, public password login is refused
     *
     * @param array<string, mixed> $fields
     */
    public static function onBeforeUserLogin(array &$fields): bool
    {
        return defined('ADMIN_SECTION') && ADMIN_SECTION === true;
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

    private static function log(string $code): void
    {
        \AddMessage2Log($code, 'belveb.auth');
    }
}
