<?php

namespace Belveb\Notify;

final class DispatchSettings
{
    public const MESSAGES_PER_RUN = 2;

    public const LEASE_SECONDS = 300;

    private const SYNC_DEFAULT = 50;

    private const BATCH_DEFAULT = 500;

    private const SECONDS_DEFAULT = 20;

    private const ATTEMPTS_DEFAULT = 3;

    /** @var array<string, true> */
    private static array $invalidLogged = [];

    public static function syncLimit(?string $raw = null): int
    {
        return self::integer($raw, 'BELVEB_NOTIFY_SYNC_LIMIT', self::SYNC_DEFAULT, 0, 500);
    }

    public static function batch(?string $raw = null): int
    {
        return self::integer($raw, 'BELVEB_NOTIFY_DISPATCH_BATCH', self::BATCH_DEFAULT, 50, 2000);
    }

    public static function seconds(?string $raw = null): int
    {
        return self::integer($raw, 'BELVEB_NOTIFY_DISPATCH_SECONDS', self::SECONDS_DEFAULT, 5, 50);
    }

    public static function attempts(?string $raw = null): int
    {
        return self::integer($raw, 'BELVEB_NOTIFY_DISPATCH_ATTEMPTS', self::ATTEMPTS_DEFAULT, 1, 10);
    }

    private static function integer(?string $raw, string $name, int $default, int $min, int $max): int
    {
        if ($raw === null) {
            $raw = defined($name) ? (string) constant($name) : '';
        }
        $raw = trim($raw);
        if ($raw === '') {
            return $default;
        }
        if (preg_match('/^[0-9]+$/', $raw) !== 1) {
            self::logInvalid($name, $default);

            return $default;
        }
        $value = (int) $raw;
        if ($value < $min || $value > $max) {
            self::logInvalid($name, $default);

            return $default;
        }

        return $value;
    }

    private static function logInvalid(string $name, int $default): void
    {
        if (isset(self::$invalidLogged[$name])) {
            return;
        }
        self::$invalidLogged[$name] = true;
        AddMessage2Log($name . ' is invalid, ' . $default . ' is used', 'belveb.notify');
    }
}
