<?php

namespace Belveb\Auth;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

final class AdminEvents
{
    /**
     * @param array<int, array<string, mixed>> $globalMenu
     * @param array<int, array<string, mixed>> $moduleMenu
     */
    public static function onBuildGlobalMenu(array &$globalMenu, array &$moduleMenu): void
    {
        if (!Access::canEdit()) {
            return;
        }
        $moduleMenu[] = [
            'parent_menu' => 'global_menu_settings',
            'section' => 'belveb_auth',
            'sort' => 80,
            'text' => Loc::getMessage('BELVEB_AUTH_MENU'),
            'title' => Loc::getMessage('BELVEB_AUTH_MENU'),
            'url' => 'belveb_auth_settings.php?lang=' . LANGUAGE_ID,
            'more_url' => ['belveb_auth_settings.php'],
            'icon' => 'sys_menu_icon',
            'items_id' => 'menu_belveb_auth',
            'items' => [],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function onEventLogGetAuditTypes(): array
    {
        return [
            'BELVEB_AUTH_SETTINGS' => (string) Loc::getMessage('BELVEB_AUTH_AUDIT_SETTINGS'),
            'BELVEB_AUTH_FAIL' => (string) Loc::getMessage('BELVEB_AUTH_AUDIT_FAIL'),
        ];
    }
}
