<?php

namespace Belveb\Awards;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

final class AwardsAdminEvents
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
        $items = [
            [
                'text' => Loc::getMessage('BELVEB_AWARDS_MENU_LIST'),
                'url' => 'belveb_awards_list.php?lang=' . LANGUAGE_ID,
                'more_url' => ['belveb_awards_edit.php'],
            ],
            [
                'text' => Loc::getMessage('BELVEB_AWARDS_MENU_ADD'),
                'url' => 'belveb_awards_edit.php?lang=' . LANGUAGE_ID,
            ],
        ];
        $iblockId = Categories::iblockId();
        if ($iblockId !== null) {
            $items[] = [
                'text' => Loc::getMessage('BELVEB_AWARDS_MENU_CATEGORIES'),
                'url' => 'iblock_element_admin.php?IBLOCK_ID=' . $iblockId
                    . '&type=belveb_awards&lang=' . LANGUAGE_ID,
            ];
        }
        $moduleMenu[] = [
            'parent_menu' => 'global_menu_services',
            'section' => 'belveb_awards',
            'sort' => 60,
            'text' => Loc::getMessage('BELVEB_AWARDS_MENU'),
            'title' => Loc::getMessage('BELVEB_AWARDS_MENU'),
            'url' => 'belveb_awards_list.php?lang=' . LANGUAGE_ID,
            'more_url' => ['belveb_awards_edit.php'],
            'icon' => 'iblock_menu_icon_iblocks',
            'items_id' => 'menu_belveb_awards',
            'items' => $items,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function onEventLogGetAuditTypes(): array
    {
        return [
            'BELVEB_AWARDS_CREATE' => (string) Loc::getMessage('BELVEB_AWARDS_AUDIT_CREATE'),
            'BELVEB_AWARDS_UPDATE' => (string) Loc::getMessage('BELVEB_AWARDS_AUDIT_UPDATE'),
            'BELVEB_AWARDS_PUBLISH' => (string) Loc::getMessage('BELVEB_AWARDS_AUDIT_PUBLISH'),
            'BELVEB_AWARDS_UNPUBLISH' => (string) Loc::getMessage('BELVEB_AWARDS_AUDIT_UNPUBLISH'),
            'BELVEB_AWARDS_DELETE' => (string) Loc::getMessage('BELVEB_AWARDS_AUDIT_DELETE'),
            'BELVEB_AWARDS_SNAPSHOT' => (string) Loc::getMessage('BELVEB_AWARDS_AUDIT_SNAPSHOT'),
        ];
    }
}
