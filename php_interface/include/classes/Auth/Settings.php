<?php

namespace Belveb\Auth;

use Bitrix\Main\Config\Option;

final class Settings
{
    public const MODULE_ID = 'belveb.auth';

    public const ATTRIBUTE = 'sAMAccountName';

    /**
     * @return array{
     *     host: string,
     *     port: string,
     *     tls: string,
     *     baseDn: string,
     *     bindDn: string,
     *     attribute: string,
     *     supportEmail: string,
     *     hasPassword: bool,
     *     debug: string,
     *     debugIps: string
     * }
     */
    public static function form(): array
    {
        $port = self::raw('port');
        $attribute = self::raw('attribute');
        $debug = self::raw('debug');

        return [
            'host' => self::raw('host'),
            'port' => $port !== '' ? $port : '389',
            'tls' => self::raw('tls'),
            'baseDn' => self::raw('base_dn'),
            'bindDn' => self::raw('bind_dn'),
            'attribute' => $attribute !== '' ? $attribute : self::ATTRIBUTE,
            'supportEmail' => self::raw('support_email'),
            'hasPassword' => self::raw('bind_password') !== '',
            'debug' => $debug === 'Y' ? 'Y' : 'N',
            'debugIps' => self::raw('debug_ips'),
        ];
    }

    public static function debugFor(string $ip): bool
    {
        if (self::raw('debug') !== 'Y') {
            return false;
        }
        $ip = trim($ip);
        if ($ip === '') {
            return false;
        }
        foreach (explode(',', self::raw('debug_ips')) as $part) {
            if (trim($part) === $ip) {
                return true;
            }
        }

        return false;
    }

    public static function supportEmail(): string
    {
        return self::raw('support_email');
    }

    /**
     * @param array<string, string> $fields
     */
    public static function save(array $fields, int $actorId): void
    {
        if (!Access::canEdit($actorId)) {
            throw new AuthException('access_denied');
        }
        $host = trim($fields['host'] ?? '');
        $port = trim($fields['port'] ?? '');
        $tls = trim($fields['tls'] ?? '');
        $baseDn = trim($fields['base_dn'] ?? '');
        $bindDn = trim($fields['bind_dn'] ?? '');
        $attribute = trim($fields['attribute'] ?? '');
        $email = trim($fields['support_email'] ?? '');
        $password = (string) ($fields['bind_password'] ?? '');
        $debug = trim($fields['debug'] ?? '');
        $debugIps = trim($fields['debug_ips'] ?? '');

        if ($host !== '' && !preg_match('/^[A-Za-z0-9.-]{1,253}$/', $host)) {
            throw new AuthException('host');
        }
        if ($port === '') {
            $port = '389';
        }
        if (!preg_match('/^\d{1,5}$/', $port) || (int) $port < 1 || (int) $port > 65535) {
            throw new AuthException('port');
        }
        if (!in_array($tls, ['', 'starttls', 'ldaps'], true)) {
            throw new AuthException('tls');
        }
        if ($attribute === '') {
            $attribute = self::ATTRIBUTE;
        }
        if (!Directory::attribute($attribute)) {
            throw new AuthException('attribute');
        }
        if (mb_strlen($baseDn) > 512 || mb_strlen($bindDn) > 512) {
            throw new AuthException('dn');
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new AuthException('email');
        }
        if (!in_array($debug, ['Y', 'N'], true)) {
            throw new AuthException('debug');
        }
        $ips = self::ips($debugIps);

        Option::set(self::MODULE_ID, 'host', $host);
        Option::set(self::MODULE_ID, 'port', $port);
        Option::set(self::MODULE_ID, 'tls', $tls);
        Option::set(self::MODULE_ID, 'base_dn', $baseDn);
        Option::set(self::MODULE_ID, 'bind_dn', $bindDn);
        Option::set(self::MODULE_ID, 'attribute', $attribute);
        Option::set(self::MODULE_ID, 'support_email', $email);
        Option::set(self::MODULE_ID, 'debug', $debug);
        Option::set(self::MODULE_ID, 'debug_ips', implode(', ', $ips));
        if ($password !== '') {
            Option::set(self::MODULE_ID, 'bind_password', $password);
        }
        AdminLog::add($actorId);
    }

    /**
     * @return array{host: string, port: int, tls: string, baseDn: string, bindDn: string, password: string, attribute: string}|null
     */
    public static function connection(): ?array
    {
        $host = self::raw('host');
        $baseDn = self::raw('base_dn');
        $bindDn = self::raw('bind_dn');
        $attribute = self::raw('attribute');
        if ($attribute === '') {
            $attribute = self::ATTRIBUTE;
        }
        if ($host === '' || $baseDn === '' || $bindDn === '' || !Directory::attribute($attribute)) {
            return null;
        }
        $port = (int) self::raw('port');
        if ($port < 1 || $port > 65535) {
            $port = 389;
        }

        return [
            'host' => $host,
            'port' => $port,
            'tls' => self::raw('tls'),
            'baseDn' => $baseDn,
            'bindDn' => $bindDn,
            'password' => self::raw('bind_password'),
            'attribute' => $attribute,
        ];
    }

    /**
     * @return list<string>
     */
    private static function ips(string $value): array
    {
        if (mb_strlen($value) > 1000) {
            throw new AuthException('debug_ips');
        }
        $ips = [];
        foreach (explode(',', $value) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (filter_var($part, FILTER_VALIDATE_IP) === false) {
                throw new AuthException('debug_ips');
            }
            if (!in_array($part, $ips, true)) {
                $ips[] = $part;
            }
        }

        return $ips;
    }

    private static function raw(string $name): string
    {
        return trim((string) Option::get(self::MODULE_ID, $name, ''));
    }
}
