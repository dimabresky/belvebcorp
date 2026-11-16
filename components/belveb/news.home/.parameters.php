<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\NewsIblockInstaller;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\SectionTable;
use Bitrix\Main\Loader;

$sections = [];
if (Loader::includeModule('iblock')) {
    $iblock = IblockTable::getList([
        'filter' => [
            '=CODE' => NewsIblockInstaller::IBLOCK_CODE,
            '=IBLOCK_TYPE_ID' => NewsIblockInstaller::TYPE_ID,
            '=ACTIVE' => 'Y',
        ],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    if (is_array($iblock)) {
        $rows = SectionTable::getList([
            'filter' => ['=IBLOCK_ID' => (int) $iblock['ID'], '=ACTIVE' => 'Y'],
            'select' => ['CODE', 'NAME'],
            'order' => ['SORT' => 'ASC', 'NAME' => 'ASC'],
        ]);
        while ($row = $rows->fetch()) {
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
        'NAME' => GetMessage('BELVEB_NEWS_HOME_SECTION') . ' ' . $index,
        'TYPE' => 'LIST',
        'VALUES' => $sections,
        'ADDITIONAL_VALUES' => 'N',
        'DEFAULT' => '',
    ];
    $parameters['SECTION_' . $index . '_SORT'] = [
        'PARENT' => 'BASE',
        'NAME' => GetMessage('BELVEB_NEWS_HOME_SECTION_SORT') . ' ' . $index,
        'TYPE' => 'STRING',
        'DEFAULT' => (string) ($index * 100),
    ];
}

$arComponentParameters = [
    'PARAMETERS' => $parameters,
];
