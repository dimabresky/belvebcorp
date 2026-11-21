<?php

namespace Belveb\Notify;

final class Retention
{
    public const DEFAULT_DAYS = 180;

    private const MIN_DAYS = 1;

    private const MAX_DAYS = 3650;

    private static bool $invalidLogged = false;

    public static function days(?string $raw = null): int
    {
        if ($raw === null) {
            $raw = defined('BELVEB_NOTIFY_RETENTION_DAYS') ? (string) BELVEB_NOTIFY_RETENTION_DAYS : '';
        }
        $raw = trim($raw);
        if ($raw === '') {
            return self::DEFAULT_DAYS;
        }
        if (preg_match('/^[0-9]+$/', $raw) !== 1) {
            self::logInvalid();

            return self::DEFAULT_DAYS;
        }
        $days = (int) $raw;
        if ($days < self::MIN_DAYS || $days > self::MAX_DAYS) {
            self::logInvalid();

            return self::DEFAULT_DAYS;
        }

        return $days;
    }

    private static function logInvalid(): void
    {
        if (self::$invalidLogged) {
            return;
        }
        self::$invalidLogged = true;
        AddMessage2Log('BELVEB_NOTIFY_RETENTION_DAYS is invalid, 180 is used', 'belveb.notify');
    }
}
