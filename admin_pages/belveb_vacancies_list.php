<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Vacancies\Access;
use Belveb\Vacancies\Iblocks;
use Belveb\Vacancies\VacancyEvents;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);
Access::requirePage();

$iblockId = Iblocks::vacanciesId();
$ready = $iblockId !== null && Loader::includeModule('iblock');
$sTableID = 'tbl_belveb_vacancies';
$oSort = new CAdminUiSorting($sTableID, 'ID', 'desc');
$lAdmin = new CAdminUiList($sTableID, $oSort);

$sectionItems = ['' => (string) Loc::getMessage('BELVEB_VACANCIES_ADM_ALL')];
$sectionNames = [];
if ($ready) {
    foreach (Iblocks::sections() as $section) {
        $sectionItems[(string) $section['id']] = $section['name'];
        $sectionNames[$section['id']] = $section['name'];
    }
}
$activeItems = [
    '' => (string) Loc::getMessage('BELVEB_VACANCIES_ADM_ALL'),
    'Y' => (string) Loc::getMessage('BELVEB_VACANCIES_ADM_YES'),
    'N' => (string) Loc::getMessage('BELVEB_VACANCIES_ADM_NO'),
];
$filterFields = [
    [
        'id' => 'NAME',
        'name' => Loc::getMessage('BELVEB_VACANCIES_ADM_FILTER_NAME'),
        'filterable' => '%',
        'default' => true,
    ],
    [
        'id' => 'ACTIVE',
        'name' => Loc::getMessage('BELVEB_VACANCIES_ADM_FILTER_ACTIVE'),
        'type' => 'list',
        'items' => $activeItems,
        'filterable' => '',
    ],
    [
        'id' => 'SECTION_ID',
        'name' => Loc::getMessage('BELVEB_VACANCIES_ADM_FILTER_SECTION'),
        'type' => 'list',
        'items' => $sectionItems,
        'filterable' => '',
    ],
];
$filterValues = [];
$lAdmin->AddFilter($filterFields, $filterValues);

global $by, $order;
$sortBy = in_array((string) $by, ['ID', 'NAME', 'ACTIVE', 'DATE_CREATE'], true) ? (string) $by : 'ID';
$sortDir = strtoupper((string) $order) === 'ASC' ? 'ASC' : 'DESC';

$lAdmin->AddHeaders([
    ['id' => 'ID', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_ID'), 'sort' => 'ID', 'default' => true],
    ['id' => 'NAME', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_NAME'), 'sort' => 'NAME', 'default' => true],
    ['id' => 'ACTIVE', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_ACTIVE'), 'sort' => 'ACTIVE', 'default' => true],
    ['id' => 'SECTION', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_SECTION'), 'default' => true],
    ['id' => 'DATE_CREATE', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_CREATED'), 'sort' => 'DATE_CREATE', 'default' => true],
]);

if ($ready) {
    $filter = [
        'IBLOCK_ID' => $iblockId,
        'CHECK_PERMISSIONS' => 'N',
    ];
    VacancyEvents::restrictAdminList($filter);
    $name = trim((string) ($filterValues['NAME'] ?? ''));
    if ($name !== '') {
        $filter['%NAME'] = $name;
    }
    $active = (string) ($filterValues['ACTIVE'] ?? '');
    if ($active === 'Y' || $active === 'N') {
        $filter['ACTIVE'] = $active;
    }
    $sectionId = (string) ($filterValues['SECTION_ID'] ?? '');
    if (isset($sectionNames[(int) $sectionId])) {
        $filter['SECTION_ID'] = (int) $sectionId;
    }

    $rows = \CIBlockElement::GetList(
        [$sortBy => $sortDir],
        $filter,
        false,
        false,
        ['ID', 'NAME', 'ACTIVE', 'IBLOCK_SECTION_ID', 'DATE_CREATE']
    );
    $rows = new CAdminUiResult($rows, $sTableID);
    $rows->NavStart();
    $lAdmin->SetNavigationParams($rows, []);
    $editLabel = (string) Loc::getMessage('BELVEB_VACANCIES_ADM_EDIT');
    $yes = (string) Loc::getMessage('BELVEB_VACANCIES_ADM_YES');
    $no = (string) Loc::getMessage('BELVEB_VACANCIES_ADM_NO');
    while ($item = $rows->Fetch()) {
        $id = (int) ($item['ID'] ?? 0);
        $editUrl = \CIBlock::GetAdminElementEditLink($iblockId, $id);
        $row = $lAdmin->AddRow($id, $item);
        $row->AddViewField(
            'NAME',
            '<a href="' . htmlspecialcharsbx($editUrl) . '">' . htmlspecialcharsbx((string) ($item['NAME'] ?? '')) . '</a>'
        );
        $row->AddViewField('ACTIVE', (string) ($item['ACTIVE'] ?? '') === 'Y' ? $yes : $no);
        $row->AddViewField('SECTION', (string) ($sectionNames[(int) ($item['IBLOCK_SECTION_ID'] ?? 0)] ?? ''));
        $row->AddActions([
            [
                'ICON' => 'edit',
                'TEXT' => $editLabel,
                'ACTION' => $lAdmin->ActionRedirect($editUrl),
            ],
        ]);
    }
    $lAdmin->AddAdminContextMenu([
        [
            'TEXT' => Loc::getMessage('BELVEB_VACANCIES_ADM_ADD'),
            'LINK' => \CIBlock::GetAdminElementEditLink($iblockId, null),
            'TITLE' => Loc::getMessage('BELVEB_VACANCIES_ADM_ADD'),
            'ICON' => 'btn_new',
        ],
    ]);
}

$lAdmin->CheckListMode();

$APPLICATION->SetTitle(Loc::getMessage('BELVEB_VACANCIES_ADM_LIST_TITLE'));
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

if (!$ready) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'ERROR',
        'MESSAGE' => Loc::getMessage('BELVEB_VACANCIES_ADM_STORAGE'),
    ]);
}
$lAdmin->DisplayFilter($filterFields);
$lAdmin->DisplayList();

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
