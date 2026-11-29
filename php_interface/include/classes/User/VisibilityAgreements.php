<?php

namespace Belveb\User;

use Bitrix\Main\Config\Option;
use Bitrix\Main\UserConsent\Internals\AgreementTable;

/**
 * Active UserConsent agreements for UI; optional role mapping for colleague visibility.
 *
 * Visibility map (photo, phone, birthday): optional .env / site option override, else auto-detect from CODE and text.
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

    /** @var list<string> Legacy installer codes — install tool may deactivate these. */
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
    private static ?array $resolvedMap = null;

    /** @var list<array{id: int, code: string, name: string, label: string}>|null */
    private static ?array $resolvedActive = null;

    /**
     * All active agreements from the admin (ACTIVE=Y), SORT then ID.
     *
     * @return list<array{id: int, code: string, name: string, label: string}>
     */
    public static function activeAgreements(): array
    {
        if (self::$resolvedActive !== null) {
            return self::$resolvedActive;
        }
        try {
            self::$resolvedActive = self::loadActive();
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }
            self::$resolvedActive = [];
        }

        return self::$resolvedActive;
    }

    /**
     * @return list<array{id: int, code: string, name: string, label: string}>
     */
    private static function loadActive(): array
    {
        $rows = [];
        $list = AgreementTable::getList([
            'filter' => ['=ACTIVE' => 'Y'],
            'select' => ['ID', 'CODE', 'NAME', 'LABEL_TEXT'],
            'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
        ]);
        while ($row = $list->fetch()) {
            if (!is_array($row)) {
                continue;
            }
            $id = (int) ($row['ID'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $label = trim((string) ($row['LABEL_TEXT'] ?? ''));
            $name = trim((string) ($row['NAME'] ?? ''));
            if ($label === '') {
                $label = $name;
            }
            $rows[] = [
                'id' => $id,
                'code' => trim((string) ($row['CODE'] ?? '')),
                'name' => $name,
                'label' => $label,
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, int> visibility role => agreement id (subset of active agreements)
     */
    public static function map(): array
    {
        if (self::$resolvedMap !== null) {
            return self::$resolvedMap;
        }
        try {
            self::$resolvedMap = self::resolveVisibilityMap();
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }
            self::$resolvedMap = [];
        }

        return self::$resolvedMap;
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
    private static function resolveVisibilityMap(): array
    {
        $map = self::verifyActive(self::fromEnv());
        foreach (self::verifyActive(self::fromOption()) as $role => $id) {
            $map[$role] = $id;
        }
        foreach (self::activeAgreements() as $row) {
            $role = self::detectRole($row['code'], $row['name'], $row['label']);
            if ($role === null || isset($map[$role])) {
                continue;
            }
            $map[$role] = $row['id'];
        }

        return $map;
    }

    public static function detectRole(string $code, string $name, string $label): ?string
    {
        $code = strtoupper(trim($code));
        $text = mb_strtolower($name . ' ' . $label);

        $byCode = [
            'SHOW_AVATAR' => self::ROLE_PHOTO,
            'SHOW_PHONE' => self::ROLE_PHONE,
            'SHOW_WORK_PHONE' => self::ROLE_PHONE,
            'SHOW_MOBILE' => self::ROLE_PHONE,
            'SHOW_BIRTHDAY' => self::ROLE_BIRTHDAY,
            'PHOTO' => self::ROLE_PHOTO,
            'AVATAR' => self::ROLE_PHOTO,
            'PHONE' => self::ROLE_PHONE,
            'BIRTHDAY' => self::ROLE_BIRTHDAY,
        ];
        if ($code !== '' && isset($byCode[$code])) {
            return $byCode[$code];
        }
        if ($code !== '') {
            if (str_contains($code, 'AVATAR') || str_contains($code, 'PHOTO')) {
                return self::ROLE_PHOTO;
            }
            if (str_contains($code, 'PHONE') || str_contains($code, 'MOBILE')) {
                return self::ROLE_PHONE;
            }
            if (str_contains($code, 'BIRTHDAY') || str_contains($code, 'BIRTHDAY')) {
                return self::ROLE_BIRTHDAY;
            }
        }
        if ($text !== '') {
            if (preg_match('/(?:фото|изображен|аватар|\bphoto\b|\bavatar\b|\bimage\b)/u', $text) === 1) {
                return self::ROLE_PHOTO;
            }
            if (preg_match('/(?:телефон|\bphone\b|мобильн|рабоч|\bmobile\b)/u', $text) === 1) {
                return self::ROLE_PHONE;
            }
            if (preg_match('/(?:рожден|\bbirthday\b|день рожд|дата рожд)/u', $text) === 1) {
                return self::ROLE_BIRTHDAY;
            }
        }

        return null;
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