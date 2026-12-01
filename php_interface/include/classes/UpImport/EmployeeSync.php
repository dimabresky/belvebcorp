<?php

namespace Belveb\UpImport;

use Belveb\Awards\Employee;
use Belveb\Departments\Employees as DeptEmployees;
use Belveb\Departments\Groups as DeptGroups;
use Belveb\Welcome\Board;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;
use CUser;

final class EmployeeSync
{
    /**
     * Whether the UP row marks the employee as dismissed (Image=Y or DTEOUT before today).
     *
     * @param array<string, mixed> $parsed
     */
    public static function isDismissedEmployee(array $parsed): bool
    {
        $imageCode = $parsed['image'] ?? '';
        $dateOut = $parsed['dateOut'] ?? null;

        return $imageCode === 'Y' || ($dateOut instanceof Date && Dates::isPast($dateOut));
    }

    /**
     * Sync employee: create or update user.
     *
     * @param array<string, mixed> $parsed
     * @param bool $dryRun
     * @return array{action: string, userId: int, error: string, unknownDepartment?: array{tab: string, indexZp: string}}
     */
    public static function sync(array $parsed, bool $dryRun): array
    {
        $tab = $parsed['tab'] ?? '';
        if ($tab === '') {
            return ['action' => 'skipped', 'userId' => 0, 'error' => 'empty_tab'];
        }

        $existingUsers = self::findByTab($tab);
        if (count($existingUsers) > 1) {
            return ['action' => 'skipped', 'userId' => 0, 'error' => 'duplicate_in_db'];
        }

        if ($existingUsers === []) {
            return self::create($parsed, $dryRun);
        }

        return self::update($existingUsers[0], $parsed, $dryRun);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function findByTab(string $tab): array
    {
        $field = Employee::tabNumberField();
        if ($field === null) {
            return [];
        }

        $rows = UserTable::getList([
            'filter' => ['=' . $field => $tab],
            'select' => ['ID', 'ACTIVE', $field],
        ])->fetchAll();

        return array_values(array_filter($rows, 'is_array'));
    }

    /**
     * @param array<string, mixed> $parsed
     */
    private static function create(array $parsed, bool $dryRun): array
    {
        $tab = $parsed['tab'];
        $lastName = $parsed['lastName'];
        $name = $parsed['name'];

        if ($lastName === '' || $name === '') {
            return ['action' => 'skipped', 'userId' => 0, 'error' => 'empty_name'];
        }

        if (self::isDismissedEmployee($parsed)) {
            return ['action' => 'skipped', 'userId' => 0, 'error' => 'dismissed_new'];
        }

        $login = self::generateLogin($tab);
        $password = self::generatePassword();

        $buildResult = self::buildFields($parsed, true, $dryRun);
        $fields = $buildResult['fields'];
        $fields['LOGIN'] = $login;
        $fields['PASSWORD'] = $password;
        $fields['CONFIRM_PASSWORD'] = $password;
        $fields['ACTIVE'] = 'Y';

        $result = ['action' => 'created', 'userId' => 0, 'error' => ''];
        if ($buildResult['unknownDepartment'] !== null) {
            $result['unknownDepartment'] = $buildResult['unknownDepartment'];
        }

        if ($dryRun) {
            return $result;
        }

        $user = new CUser();
        $userId = $user->Add($fields);

        if (!$userId) {
            return ['action' => 'failed', 'userId' => 0, 'error' => 'save'];
        }

        self::assignGroups((int) $userId, $parsed, true);
        self::afterSync();

        $result['userId'] = (int) $userId;
        return $result;
    }

    /**
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $parsed
     */
    private static function update(array $existing, array $parsed, bool $dryRun): array
    {
        $userId = (int) $existing['ID'];
        $isAdminDeactivated = self::isAdminDeactivated($userId);

        $buildResult = self::buildFields($parsed, false, $dryRun);
        $fields = $buildResult['fields'];

        $dateOut = $parsed['dateOut'] ?? null;
        $isDeactivating = false;

        if (self::isDismissedEmployee($parsed)) {
            if ($existing['ACTIVE'] === 'Y') {
                $fields['ACTIVE'] = 'N';
                $isDeactivating = true;
            }
        } elseif ($dateOut === null || Dates::isTodayOrFuture($dateOut)) {
            if ($existing['ACTIVE'] === 'N' && !$isAdminDeactivated) {
                $fields['ACTIVE'] = 'Y';
            }
        }

        $result = ['action' => $isDeactivating ? 'deactivated' : 'updated', 'userId' => $userId, 'error' => ''];
        if ($buildResult['unknownDepartment'] !== null) {
            $result['unknownDepartment'] = $buildResult['unknownDepartment'];
        }

        if ($fields === []) {
            if (!$dryRun) {
                self::assignGroups($userId, $parsed, false);
            }
            return $result;
        }

        if ($dryRun) {
            return $result;
        }

        $user = new CUser();
        $success = $user->Update($userId, $fields);

        if (!$success) {
            return ['action' => 'failed', 'userId' => $userId, 'error' => 'save'];
        }

        self::assignGroups($userId, $parsed, false);
        self::afterSync();

        return $result;
    }

    /**
     * @param array<string, mixed> $parsed
     * @return array{fields: array<string, mixed>, unknownDepartment: array{tab: string, indexZp: string}|null}
     */
    private static function buildFields(array $parsed, bool $isNew, bool $dryRun = false): array
    {
        $fields = [];
        $unknownDepartment = null;

        $fields['LAST_NAME'] = $parsed['lastName'];
        $fields['NAME'] = $parsed['name'];
        $fields['SECOND_NAME'] = $parsed['secondName'];

        if ($parsed['position'] !== '' || $isNew) {
            $fields['WORK_POSITION'] = $parsed['position'];
        }

        $tabField = Employee::tabNumberField();
        if ($tabField !== null) {
            $fields[$tabField] = $parsed['tab'];
        }

        if (self::hasUserField('UF_START_DATE')) {
            $fields['UF_START_DATE'] = $parsed['dateIn'];
        }

        $dateOutField = Employee::dismissField();
        if ($dateOutField !== null) {
            $fields[$dateOutField] = $parsed['dateOut'];
        }

        if ($parsed['birthday'] !== null || $isNew) {
            $fields['PERSONAL_BIRTHDAY'] = $parsed['birthday'];
        }

        $deptResult = DepartmentMap::find($parsed['indexZp'], $parsed['leaf'], $parsed['tab'], $dryRun);
        if ($deptResult['notFound']) {
            $unknownDepartment = ['tab' => $parsed['tab'], 'indexZp' => $parsed['indexZp']];
        }
        
        if ($deptResult['id'] !== null && $deptResult['id'] > 0) {
            if (self::hasUserField('UF_DEPARTMENT')) {
                $fields['UF_DEPARTMENT'] = $deptResult['id'];
            }
        }

        return [
            'fields' => array_filter($fields, static fn($v) => $v !== null),
            'unknownDepartment' => $unknownDepartment,
        ];
    }

    /**
     * @param array<string, mixed> $parsed
     */
    private static function assignGroups(int $userId, array $parsed, bool $isNewUser): void
    {
        $groups = Groups::assign(
            $parsed['indexZp'],
            $parsed['leaf'],
            $parsed['cat'],
            $parsed['position']
        );

        Groups::syncUserGroups($userId, $groups, !$isNewUser);
        if (!defined('BELVEB_SKIP_DEPT_GROUP_SYNC') || constant('BELVEB_SKIP_DEPT_GROUP_SYNC') !== true) {
            DeptGroups::syncUser($userId);
        }
    }

    private static function generateLogin(string $tab): string
    {
        $base = 'up' . $tab;
        $suffix = 2;

        while (self::loginExists($base)) {
            $base = 'up' . $tab . '_' . $suffix;
            $suffix++;
        }

        return $base;
    }

    private static function loginExists(string $login): bool
    {
        $row = UserTable::getList([
            'filter' => ['=LOGIN' => $login],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }

    private static function generatePassword(): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        $password = '';
        for ($i = 0; $i < 16; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return $password;
    }

    /**
     * Check if user was manually deactivated by admin.
     * Uses UF_UP_MANUAL_DEACTIVATED flag (1 = manually deactivated, do not reactivate).
     */
    private static function isAdminDeactivated(int $userId): bool
    {
        if (!self::hasUserField('UF_UP_MANUAL_DEACTIVATED')) {
            return false;
        }

        $row = UserTable::getList([
            'filter' => ['=ID' => $userId],
            'select' => ['ID', 'UF_UP_MANUAL_DEACTIVATED'],
            'limit' => 1,
        ])->fetch();

        if (!is_array($row)) {
            return false;
        }

        return !empty($row['UF_UP_MANUAL_DEACTIVATED']);
    }

    private static function hasUserField(string $code): bool
    {
        static $cache = [];

        if (array_key_exists($code, $cache)) {
            return $cache[$code];
        }

        $row = \CUserTypeEntity::GetList([], [
            'ENTITY_ID' => 'USER',
            'FIELD_NAME' => $code,
        ])->Fetch();

        $cache[$code] = is_array($row);

        return $cache[$code];
    }

    private static function afterSync(): void
    {
        if (class_exists(DeptEmployees::class)) {
            DeptEmployees::forget();
        }

        if (class_exists(Board::class)) {
            Board::forget();
        }
    }
}
