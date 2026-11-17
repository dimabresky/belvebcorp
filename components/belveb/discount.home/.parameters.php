<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\DiscountIblockInstaller;
use Bitrix\Main\Loader;

$sections = [];
if (Loader::includeModule('iblock')) {
    $iblock = \CIBlock::GetList([], [
        'TYPE' => DiscountIblockInstaller::TYPE_ID,
        'CODE' => DiscountIblockInstaller::IBLOCK_CODE,
        'ACTIVE' => 'Y',
        'CHECK_PERMISSIONS' => 'N',
    ])->Fetch();
    if (is_array($iblock)) {
        $rows = \CIBlockSection::GetList(
            ['SORT' => 'ASC', 'NAME' => 'ASC'],
            ['IBLOCK_ID' => (int) $iblock['ID'], 'ACTIVE' => 'Y', 'CHECK_PERMISSIONS' => 'N'],
            false,
            ['CODE', 'NAME']
        );
        while ($row = $rows->Fetch()) {
            $code = (string) ($row['CODE'] ?? '');
            if (preg_match('/^[a-z0-9-]+$/', $code) !== 1) {
                continue;
            }
            $sections[$code] = (string) $row['NAME'];
        }
    }
}

$parameters = [];
for ($index = 1; $index <= 3; $index++) {
    $parameters['SECTION_' . $index] = [
        'PARENT' => 'BASE',
        'NAME' => GetMessage('BELVEB_DISCOUNT_HOME_SECTION') . ' ' . $index,
        'TYPE' => 'LIST',
        'VALUES' => $sections,
        'ADDITIONAL_VALUES' => 'N',
        'DEFAULT' => '',
    ];
    $parameters['SECTION_' . $index . '_SORT'] = [
        'PARENT' => 'BASE',
        'NAME' => GetMessage('BELVEB_DISCOUNT_HOME_SECTION_SORT') . ' ' . $index,
        'TYPE' => 'STRING',
        'DEFAULT' => (string) ($index * 100),
    ];
}

$parameters['CACHE_TIME'] = [
    'DEFAULT' => 3600,
];
$parameters['CACHE_GROUPS'] = [
    'PARENT' => 'CACHE_SETTINGS',
    'NAME' => GetMessage('BELVEB_DISCOUNT_HOME_CACHE_GROUPS'),
    'TYPE' => 'CHECKBOX',
    'DEFAULT' => 'Y',
];

$arComponentParameters = [
    'PARAMETERS' => $parameters,
];
