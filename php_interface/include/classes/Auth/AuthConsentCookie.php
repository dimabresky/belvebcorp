<?php

namespace Belveb\Auth;

use Bitrix\Main\Context;
use Bitrix\Main\Web\Cookie;
use Bitrix\Main\Web\Json;

/**
 * Browser cookie for /auth/ agreement checkbox defaults (master + agreement ids).
 */
final class AuthConsentCookie
{
    public const NAME = 'belveb_auth_consents';

    private const TTL = 31536000;

    /**
     * @param list<int> $chosenIds
     * @param list<int> $activeIds
     */
    public static function syncFromLogin(array $chosenIds, array $activeIds): void
    {
        try {
            self::send(self::buildPayload($chosenIds, $activeIds));
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }
        }
    }

    /**
     * @param list<int|string> $chosenIds
     * @param list<int|string> $activeIds
     * @return array<string, mixed>
     */
    public static function buildPayload(array $chosenIds, array $activeIds): array
    {
        $chosen = array_flip(self::numbers($chosenIds));
        $active = self::numbers($activeIds);
        $payload = [
            'v' => 1,
            'active' => $active,
            'master' => false,
        ];
        $allOn = $active !== [];
        foreach ($active as $id) {
            if (isset($chosen[$id])) {
                $payload[(string) $id] = true;
            } else {
                $allOn = false;
            }
        }
        $payload['master'] = $allOn;

        return $payload;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function send(array $payload): void
    {
        $json = Json::encode($payload, JSON_UNESCAPED_UNICODE);
        $cookie = new Cookie(self::NAME, $json, time() + self::TTL);
        $cookie->setPath('/');
        $cookie->setHttpOnly(false);
        $cookie->setSecure(self::isHttps());
        if (defined(Cookie::class . '::SAME_SITE_LAX')) {
            $cookie->setSameSite(Cookie::SAME_SITE_LAX);
        }
        Context::getCurrent()->getResponse()->addCookie($cookie);
    }

    /**
     * @param list<int|string> $ids
     * @return list<int>
     */
    private static function numbers(array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            $number = (int) $id;
            if ($number > 0) {
                $out[$number] = $number;
            }
        }

        return array_values($out);
    }

    private static function isHttps(): bool
    {
        $request = Context::getCurrent()->getRequest();

        return $request->isHttps();
    }
}