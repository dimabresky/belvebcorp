<?php

namespace Belveb\Vacancies;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

final class VacancyAdminEvents
{
    public const LIST_PAGE = 'belveb_vacancies_list.php';

    /** @var list<string> */
    private const LIST_SCRIPTS = ['iblock_list_admin.php', 'iblock_element_admin.php'];

    /**
     * @param array<int, array<string, mixed>> $globalMenu
     * @param array<int, array<string, mixed>> $moduleMenu
     */
    public static function onBuildGlobalMenu(array &$globalMenu, array &$moduleMenu): void
    {
        if (!Access::canManage()) {
            return;
        }
        $list = self::LIST_PAGE . '?lang=' . LANGUAGE_ID;
        $items = [
            [
                'text' => Loc::getMessage('BELVEB_VACANCIES_MENU_LIST'),
                'url' => $list,
            ],
        ];
        $vacanciesId = Iblocks::vacanciesId();
        if ($vacanciesId !== null && Loader::includeModule('iblock')) {
            $items[] = [
                'text' => Loc::getMessage('BELVEB_VACANCIES_MENU_ADD'),
                'url' => \CIBlock::GetAdminElementEditLink($vacanciesId, null),
            ];
        }
        $departmentsId = Iblocks::departmentsId();
        if ($departmentsId !== null && Loader::includeModule('iblock')) {
            $items[] = [
                'text' => Loc::getMessage('BELVEB_VACANCIES_MENU_DEPARTMENTS'),
                'url' => \CIBlock::GetAdminElementListLink($departmentsId, ['find_section_section' => 0]),
            ];
        }
        $moduleMenu[] = [
            'parent_menu' => 'global_menu_services',
            'section' => 'belveb_vacancies',
            'sort' => 70,
            'text' => Loc::getMessage('BELVEB_VACANCIES_MENU'),
            'title' => Loc::getMessage('BELVEB_VACANCIES_MENU'),
            'url' => $list,
            'icon' => 'iblock_menu_icon_iblocks',
            'items_id' => 'menu_belveb_vacancies',
            'items' => $items,
        ];
    }

    public static function onProlog(): void
    {
        if (!defined('ADMIN_SECTION') || ADMIN_SECTION !== true) {
            return;
        }
        $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $iblockId = (int) ($_REQUEST['IBLOCK_ID'] ?? 0);
        $elementId = (int) ($_REQUEST['ID'] ?? 0);
        if (!self::shouldRedirect($script, $iblockId, $elementId)) {
            return;
        }
        LocalRedirect('/bitrix/admin/' . self::LIST_PAGE . '?lang=' . LANGUAGE_ID);
    }

    /**
     * HR is sent away from the standard vacancies list and from another HR's edit form.
     */
    public static function shouldRedirect(string $script, int $iblockId, int $elementId): bool
    {
        $scope = Access::scopeUserId();
        $vacanciesId = Iblocks::vacanciesId();
        if ($scope === null || $vacanciesId === null || $iblockId !== $vacanciesId) {
            return false;
        }
        $script = basename($script);
        if (in_array($script, self::LIST_SCRIPTS, true)) {
            return true;
        }
        if ($script !== 'iblock_element_edit.php' || $elementId < 1) {
            return false;
        }

        return VacancyEvents::responsibleUserId($elementId) !== $scope;
    }
}
