<?php

namespace Belveb\Auth;

use Bitrix\Main\Web\Json;

final class AuthLog
{
    /**
     * @param array<string, mixed> $context
     */
    public static function fail(string $code, string $login, array $context = []): void
    {
        unset(
            $context['password'],
            $context['bind_password'],
            $context['bindPassword'],
            $context['passwd'],
        );
        $login = trim($login);
        if (mb_strlen($login) > 64) {
            $login = mb_substr($login, 0, 64);
        }
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if (mb_strlen($ip) > 64) {
            $ip = mb_substr($ip, 0, 64);
        }
        $row = [
            'code' => $code,
            'login' => $login,
            'ip' => $ip,
            'step' => self::clip(self::line($context, 'step'), 64),
            'errno' => (int) ($context['errno'] ?? 0),
            'error' => self::clip(self::line($context, 'error'), 500),
            'diag' => self::clip(self::line($context, 'diag'), 500),
            'ad' => self::clip(self::line($context, 'ad'), 16),
            'text' => self::clip(self::line($context, 'text'), 500),
        ];
        try {
            $json = Json::encode($row);
        } catch (\Throwable) {
            $json = $code;
        }
        \Belveb\UploadLog::write('ad_logs', $json);
        try {
            \CEventLog::Add([
                'SEVERITY' => \CEventLog::SEVERITY_WARNING,
                'AUDIT_TYPE_ID' => 'BELVEB_AUTH_FAIL',
                'MODULE_ID' => 'main',
                'ITEM_ID' => 'ad',
                'DESCRIPTION' => $json,
            ]);
        } catch (\Throwable $exception) {
            \Belveb\UploadLog::write('ad_logs', $exception->getMessage());
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private static function line(array $context, string $key): string
    {
        $value = $context[$key] ?? '';
        if (!is_scalar($value)) {
            return '';
        }

        return str_replace(["\r", "\n"], ' ', trim((string) $value));
    }

    private static function clip(string $value, int $limit): string
    {
        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        return mb_substr($value, 0, $limit);
    }
}
