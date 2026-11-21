<?php

namespace Belveb\Notify;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

final class NotifyAdminEvents
{
    public static function onBuildGlobalMenu(array &$globalMenu, array &$moduleMenu): void
    {
        if (!Access::canManage()) {
            return;
        }
        $moduleMenu[] = [
            'parent_menu' => 'global_menu_services',
            'section' => 'belveb_notify',
            'sort' => 50,
            'text' => Loc::getMessage('BELVEB_NOTIFY_ADM_MENU'),
            'title' => Loc::getMessage('BELVEB_NOTIFY_ADM_MENU_TITLE'),
            'url' => 'belveb_notify_list.php?lang=' . LANGUAGE_ID,
            'more_url' => ['belveb_notify_edit.php', 'belveb_notify_view.php'],
            'icon' => 'sender_menu_icon',
            'items_id' => 'menu_belveb_notify',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function onEventLogGetAuditTypes(): array
    {
        return [
            'BELVEB_NOTIFY_SEND' => (string) Loc::getMessage('BELVEB_NOTIFY_ADM_AUDIT_SEND'),
            'BELVEB_NOTIFY_DELETE' => (string) Loc::getMessage('BELVEB_NOTIFY_ADM_AUDIT_DELETE'),
            'BELVEB_NOTIFY_CANCEL' => (string) Loc::getMessage('BELVEB_NOTIFY_ADM_AUDIT_CANCEL'),
            'BELVEB_NOTIFY_RETRY' => (string) Loc::getMessage('BELVEB_NOTIFY_ADM_AUDIT_RETRY'),
        ];
    }
}
