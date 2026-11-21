<?php

namespace Belveb\Vacancies;

use Belveb\VacanciesInstaller;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

final class VacanciesAdminEvents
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
        $lang = LANGUAGE_ID;
        $items = [];
        if (Loader::includeModule('iblock')) {
            $vacanciesId = Iblocks::vacanciesId();
            if ($vacanciesId !== null) {
                $items[] = [
                    'text' => Loc::getMessage('BELVEB_VACANCIES_MENU_VACANCIES'),
                    'url' => 'iblock_element_admin.php?IBLOCK_ID=' . $vacanciesId
                        . '&type=' . Iblocks::TYPE_ID . '&lang=' . $lang,
                ];
            }
            $departmentsId = Iblocks::departmentsId();
            if ($departmentsId !== null) {
                $items[] = [
                    'text' => Loc::getMessage('BELVEB_VACANCIES_MENU_DEPARTMENTS'),
                    'url' => 'iblock_element_admin.php?IBLOCK_ID=' . $departmentsId
                        . '&type=' . Iblocks::TYPE_ID . '&lang=' . $lang,
                ];
            }
        }
        $items[] = [
            'text' => self::applicationsLabel(),
            'url' => 'belveb_vacancies_applications.php?lang=' . $lang,
        ];
        if (Access::canEditSettings()) {
            $items[] = [
                'text' => Loc::getMessage('BELVEB_VACANCIES_MENU_SETTINGS'),
                'url' => 'belveb_vacancies_settings.php?lang=' . $lang,
            ];
        }
        $moduleMenu[] = [
            'parent_menu' => 'global_menu_services',
            'section' => 'belveb_vacancies',
            'sort' => 70,
            'text' => Loc::getMessage('BELVEB_VACANCIES_MENU'),
            'title' => Loc::getMessage('BELVEB_VACANCIES_MENU'),
            'url' => 'belveb_vacancies_applications.php?lang=' . $lang,
            'more_url' => ['belveb_vacancies_application.php', 'belveb_vacancies_settings.php'],
            'icon' => 'iblock_menu_icon_iblocks',
            'items_id' => 'menu_belveb_vacancies',
            'items' => $items,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function onEventLogGetAuditTypes(): array
    {
        return [
            'BELVEB_VACANCIES_APPLY' => (string) Loc::getMessage('BELVEB_VACANCIES_AUDIT_APPLY'),
            'BELVEB_VACANCIES_STATUS' => (string) Loc::getMessage('BELVEB_VACANCIES_AUDIT_STATUS'),
            'BELVEB_VACANCIES_NOTE' => (string) Loc::getMessage('BELVEB_VACANCIES_AUDIT_NOTE'),
            'BELVEB_VACANCIES_DELETE' => (string) Loc::getMessage('BELVEB_VACANCIES_AUDIT_DELETE'),
            'BELVEB_VACANCIES_MAIL' => (string) Loc::getMessage('BELVEB_VACANCIES_AUDIT_MAIL'),
            'BELVEB_VACANCIES_SETTINGS' => (string) Loc::getMessage('BELVEB_VACANCIES_AUDIT_SETTINGS'),
        ];
    }

    private static function applicationsLabel(): string
    {
        $label = (string) Loc::getMessage('BELVEB_VACANCIES_MENU_APPLICATIONS');
        if (!VacanciesInstaller::tableReady()) {
            return $label;
        }
        try {
            $filter = ['=STATUS' => ApplicationTable::STATUS_NEW];
            $scope = Access::scopeUserId();
            if ($scope !== null) {
                $filter['=RESPONSIBLE_ID'] = $scope;
            }
            $label .= ' (' . ApplicationTable::getCount($filter) . ')';
        } catch (\Throwable) {
        }

        return $label;
    }
}
