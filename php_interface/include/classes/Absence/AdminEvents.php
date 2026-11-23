<?php

namespace Belveb\Absence;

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
        if (!Access::canManage()) {
            return;
        }
        $moduleMenu[] = [
            'parent_menu' => 'global_menu_services',
            'section' => 'belveb_absence',
            'sort' => 75,
            'text' => Loc::getMessage('BELVEB_ABSENCE_MENU'),
            'title' => Loc::getMessage('BELVEB_ABSENCE_MENU'),
            'url' => 'belveb_absence_list.php?lang=' . LANGUAGE_ID,
            'more_url' => ['belveb_absence_edit.php'],
            'icon' => 'iblock_menu_icon_iblocks',
            'items_id' => 'menu_belveb_absence',
            'items' => [
                [
                    'text' => Loc::getMessage('BELVEB_ABSENCE_MENU_LIST'),
                    'url' => 'belveb_absence_list.php?lang=' . LANGUAGE_ID,
                    'more_url' => ['belveb_absence_edit.php'],
                ],
                [
                    'text' => Loc::getMessage('BELVEB_ABSENCE_MENU_ADD'),
                    'url' => 'belveb_absence_edit.php?lang=' . LANGUAGE_ID,
                ],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function onEventLogGetAuditTypes(): array
    {
        return [
            'BELVEB_ABSENCE_CREATE' => (string) Loc::getMessage('BELVEB_ABSENCE_AUDIT_CREATE'),
            'BELVEB_ABSENCE_UPDATE' => (string) Loc::getMessage('BELVEB_ABSENCE_AUDIT_UPDATE'),
            'BELVEB_ABSENCE_DELETE' => (string) Loc::getMessage('BELVEB_ABSENCE_AUDIT_DELETE'),
            'BELVEB_ABSENCE_ACTIVATE' => (string) Loc::getMessage('BELVEB_ABSENCE_AUDIT_ACTIVATE'),
            'BELVEB_ABSENCE_DEACTIVATE' => (string) Loc::getMessage('BELVEB_ABSENCE_AUDIT_DEACTIVATE'),
        ];
    }
}
