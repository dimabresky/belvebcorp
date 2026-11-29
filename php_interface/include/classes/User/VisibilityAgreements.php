<?php

namespace Belveb\User;

use Bitrix\Main\Config\Option;
use Bitrix\Main\UserConsent\Internals\AgreementTable;

/**
 * Maps colleague-visibility roles to Bitrix UserConsent agreement IDs from the admin panel.
 *
 * Priority: .env ids (BELVEB_VISIBILITY_AGREEMENT_*_ID) → site option belveb / visibility_map JSON
 * → active agreements whose CODE is not in {@see INSTALLER_CODES}, in ID order (needs exactly three).
 */
final class VisibilityAgreements
{
    public const ROLE_PHOTO = 'photo';

    public const ROLE_PHONE = 'phone';

    public const ROLE_BIRTHDAY = 'birthday';

    /** @var list<string> */
    public const ROLES = [
        self::ROLE_PHOTO,
        self::ROLE_PHONE,
        self::ROLE_BIRTHDAY,
    ];

    /** @var list<string> Codes created by the portal installer — never treated as admin agreements. */
    public const INSTALLER_CODES = [
        'SHOW_AVATAR',
        'SHOW_WORK_PHONE',
        'SHOW_MOBILE',
        'SHOW_PHONE',
        'SHOW_BIRTHDAY',
    ];

    private const OPTION_MODULE = 'belveb';

    private const OPTION_NAME = 'visibility_map';

    /** @var array<string, int>|null */
    private static ?array $resolved = null;

    /**
     * @return array<string, int> role => agreement id
     */
    public static function map(): array
    {
        if (self::$resolved !== null) {
            return self::$resolved;
        }
        try {
            self::$resolved = self::resolve();
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }
            self::$resolved = [];
        }

        return self::$resolved;
    }

    /**
     * @return list<int>
     */
    public static function ids(): array
    {
        return array_values(self::map());
    }

    /**
     * @return array<string, int>
     */
    private static function resolve(): array
    {
        $fromEnv = self::fromEnv();
        if (count($fromEnv) === count(self::ROLES)) {
            return self::verifyActive($fromEnv);
        }
        $fromOption = self::fromOption();
        if (count($fromOption) === count(self::ROLES)) {
            return self::verifyActive($fromOption);
        }
        $fallback = self::fromActiveExcludingInstaller();
        if (count($fallback) === count(self::ROLES)) {
            return $fallback;
        }

        return self::verifyActive(array_merge($fromEnv, $fromOption, $fallback));
    }

    /**
     * @return array<string, int>
     */
    private static function fromEnv(): array
    {
        $map = [];
        foreach (self::ROLES as $role) {
            $id = self::envId($role);
            if ($id > 0) {
                $map[$role] = $id;
            }
        }

        return $map;
    }

    private static function envId(string $role): int
    {
        $name = 'BELVEB_VISIBILITY_AGREEMENT_' . strtoupper($role) . '_ID';
        if (defined($name)) {
            return (int) constant($name);
        }

        return (int) belvebEnv($name);
    }

    /**
     * @return array<string, int>
     */
    private static function fromOption(): array
    {
        $raw = (string) Option::get(self::OPTION_MODULE, self::OPTION_NAME, '');
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $map = [];
        foreach (self::ROLES as $role) {
            $id = (int) ($decoded[$role] ?? 0);
            if ($id > 0) {
                $map[$role] = $id;
            }
        }

        return $map;
    }

    /**
     * @return array<string, int>
     */
    private static function fromActiveExcludingInstaller(): array
    {
        $installer = array_fill_keys(self::INSTALLER_CODES, true);
        $candidates = [];
        $list = AgreementTable::getList([
            'filter' => ['=ACTIVE' => 'Y'],
            'select' => ['ID', 'CODE'],
            'order' => ['ID' => 'ASC'],
        ]);
        while ($row = $list->fetch()) {
            if (!is_array($row)) {
                continue;
            }
            $code = trim((string) ($row['CODE'] ?? ''));
            if ($code !== '' && isset($installer[$code])) {
                continue;
            }
            $id = (int) ($row['ID'] ?? 0);
            if ($id > 0) {
                $candidates[] = $id;
            }
        }
        if (count($candidates) !== count(self::ROLES)) {
            return [];
        }
        $map = [];
        foreach (self::ROLES as $index => $role) {
            $map[$role] = $candidates[$index];
        }

        return $map;
    }

    /**
     * @param array<string, int> $map
     * @return array<string, int>
     */
    private static function verifyActive(array $map): array
    {
        if ($map === []) {
            return [];
        }
        $ids = array_values($map);
        $active = [];
        $list = AgreementTable::getList([
            'filter' => ['=ACTIVE' => 'Y', '@ID' => $ids],
            'select' => ['ID'],
        ]);
        while ($row = $list->fetch()) {
            if (!is_array($row)) {
                continue;
            }
            $id = (int) ($row['ID'] ?? 0);
            if ($id > 0) {
                $active[$id] = true;
            }
        }
        $out = [];
        foreach ($map as $role => $id) {
            if (isset($active[$id])) {
                $out[$role] = $id;
            }
        }

        return $out;
    }
}