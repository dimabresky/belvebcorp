<?php

namespace Belveb\Access;

use Belveb\Departments\Groups;

/**
 * Admin UI limits for dept_manager: no administrators, no create/delete, no group escalation.
 */
final class DeptManagerAdminEvents
{
    /** @var list<string> */
    private const USER_SCRIPTS = ['user_edit.php', 'user_admin.php'];

    public static function onProlog(): void
    {
        if (!defined('ADMIN_SECTION') || ADMIN_SECTION !== true) {
            return;
        }

        global $USER;
        if (!is_object($USER) || !$USER->IsAuthorized() || $USER->IsAdmin()) {
            return;
        }

        $userId = (int) $USER->GetID();
        if (!Groups::userHasGlobalDeptManagerRole($userId)) {
            return;
        }

        $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if (!in_array($script, self::USER_SCRIPTS, true)) {
            return;
        }

        if ($script === 'user_edit.php') {
            $targetId = (int) ($_REQUEST['ID'] ?? 0);
            if ($targetId < 1) {
                self::deny();
            }
            if ($targetId !== $userId && Groups::isTargetAdmin($targetId)) {
                self::deny();
            }
        }
    }

    private static function deny(): void
    {
        if (!headers_sent()) {
            header($_SERVER['SERVER_PROTOCOL'] . ' 403 Forbidden');
        }
        echo 'Доступ запрещён';
        exit;
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onBeforeUserDelete(int $userId): bool
    {
        global $USER;
        if (!is_object($USER) || !$USER->IsAuthorized() || $USER->IsAdmin()) {
            return true;
        }

        $editorId = (int) $USER->GetID();
        if (!Groups::userHasGlobalDeptManagerRole($editorId)) {
            return true;
        }

        global $APPLICATION;

        return is_object($APPLICATION)
            ? $APPLICATION->ThrowException('Удаление пользователей недоступно для ответственного по подразделению')
            : false;
    }

  /**
     * @param array<string, mixed> $fields
     */
    public static function onBeforeUserUpdate(array &$fields): bool
    {
        global $USER;
        if (!is_object($USER) || !$USER->IsAuthorized() || $USER->IsAdmin()) {
            return true;
        }

        $editorId = (int) $USER->GetID();
        if (!Groups::userHasGlobalDeptManagerRole($editorId)) {
            return true;
        }

        $targetId = (int) ($fields['ID'] ?? 0);
        if ($targetId < 1) {
            global $APPLICATION;

            return is_object($APPLICATION)
                ? $APPLICATION->ThrowException('Создание пользователей недоступно для ответственного по подразделению')
                : false;
        }

        if ($targetId !== $editorId && Groups::isTargetAdmin($targetId)) {
            global $APPLICATION;

            return is_object($APPLICATION)
                ? $APPLICATION->ThrowException('Нельзя изменять учётные записи администраторов')
                : false;
        }

        self::stripGroupEscalation($fields);

        return true;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function stripGroupEscalation(array &$fields): void
    {
        foreach (['GROUP_ID', 'GROUPS', 'UF_GROUP', 'UF_GROUPS'] as $key) {
            if (array_key_exists($key, $fields)) {
                unset($fields[$key]);
            }
        }
    }
}