<?php

namespace Belveb\User;

use Bitrix\Main\UserConsent\Agreement;
use Bitrix\Main\UserConsent\Internals\AgreementTable;

/**
 * Active UserConsent agreements for UI; colleague visibility roles from local/.env agreement ids only.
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

    /** @var array<string, int>|null */
    private static ?array $resolvedMap = null;

    /** @var list<array{id: int, code: string, name: string, label: string, labelText: string}>|null */
    private static ?array $resolvedActive = null;

    /**
     * All active agreements from the admin (ACTIVE=Y), ID ascending.
     *
     * @return list<array{id: int, code: string, name: string, label: string, labelText: string}>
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
     * @return list<array{id: int, code: string, name: string, label: string, labelText: string}>
     */
    private static function loadActive(): array
    {
        $rows = [];
        $list = AgreementTable::getList([
            'filter' => ['=ACTIVE' => Agreement::ACTIVE],
            'select' => ['ID', 'CODE', 'NAME', 'LABEL_TEXT'],
            'order' => ['ID' => 'ASC'],
        ]);
        while ($row = $list->fetch()) {
            if (!is_array($row)) {
                continue;
            }
            $id = (int) ($row['ID'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $labelText = trim((string) ($row['LABEL_TEXT'] ?? ''));
            $name = trim((string) ($row['NAME'] ?? ''));
            $label = $labelText !== '' ? $labelText : $name;
            $rows[] = [
                'id' => $id,
                'code' => trim((string) ($row['CODE'] ?? '')),
                'name' => $name,
                'label' => $label,
                'labelText' => $labelText,
            ];
        }

        return $rows;
    }

    /**
     * Colleague visibility: role => active agreement id from BELVEB_VISIBILITY_AGREEMENT_*_ID (fail-closed when unset).
     *
     * @return array<string, int>
     */
    public static function map(): array
    {
        if (self::$resolvedMap !== null) {
            return self::$resolvedMap;
        }
        try {
            self::$resolvedMap = self::verifyActive(self::fromEnv());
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
     * Profile/auth switch key: env-bound visibility role or {@code a<agreement id>} for other active agreements.
     */
    public static function uiRoleForAgreementId(int $id): string
    {
        if ($id < 1) {
            return '';
        }
        foreach (self::map() as $role => $agreementId) {
            if ($agreementId === $id) {
                return $role;
            }
        }

        return 'a' . $id;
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
            'filter' => ['=ACTIVE' => Agreement::ACTIVE, '@ID' => $ids],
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