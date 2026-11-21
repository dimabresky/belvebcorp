<?php

namespace Belveb;

use Belveb\User\Avatar;
use Belveb\Vacancies\Departments;

/**
 * Avatar color on create. Department name on UF_DEPARTMENT save.
 */
final class UserEvents
{
    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterUserAdd(array $fields): void
    {
        $id = (int) ($fields['ID'] ?? 0);
        if ($id < 1 || empty($fields['RESULT'])) {
            return;
        }

        if (array_key_exists('UF_DEPARTMENT', $fields)) {
            $user = new \CUser();
            $ok = $user->Update($id, ['WORK_DEPARTMENT' => self::workDepartment($fields['UF_DEPARTMENT'])]);
            if ($ok === false) {
                \AddMessage2Log(
                    'WORK_DEPARTMENT sync failed for user ' . $id . ': ' . (string) $user->LAST_ERROR,
                    'belveb.user'
                );
            }
        }

        $stored = trim((string) ($fields['UF_AVATAR_COLOR'] ?? ''));
        if (isset(Avatar::PALETTE[$stored])) {
            return;
        }

        Avatar::colorCode($id, $stored);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onBeforeUserUpdate(array &$fields): bool
    {
        if (!array_key_exists('UF_DEPARTMENT', $fields)) {
            return true;
        }
        $fields['WORK_DEPARTMENT'] = self::workDepartment($fields['UF_DEPARTMENT']);

        return true;
    }

    private static function workDepartment(mixed $raw): string
    {
        $id = self::departmentId($raw);
        if ($id < 1) {
            return '';
        }
        $row = Departments::byId($id);
        if ($row === null || $row['active'] !== true) {
            return '';
        }

        return $row['name'];
    }

    private static function departmentId(mixed $raw): int
    {
        if (is_array($raw)) {
            foreach ($raw as $item) {
                $id = self::departmentId($item);
                if ($id > 0) {
                    return $id;
                }
            }

            return 0;
        }
        if (is_int($raw) || (is_string($raw) && preg_match('/^-?\d+$/', $raw) === 1)) {
            return max(0, (int) $raw);
        }

        return 0;
    }
}
