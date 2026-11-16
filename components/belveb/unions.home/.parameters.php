<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\AssociationsIblockInstaller;
use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;

$elements = [];
if (Loader::includeModule('iblock')) {
    $iblock = IblockTable::getList([
        'filter' => [
            '=CODE' => AssociationsIblockInstaller::IBLOCK_CODE,
            '=IBLOCK_TYPE_ID' => AssociationsIblockInstaller::TYPE_ID,
            '=ACTIVE' => 'Y',
        ],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    if (is_array($iblock)) {
        $rows = ElementTable::getList([
            'filter' => ['=IBLOCK_ID' => (int) $iblock['ID'], '=ACTIVE' => 'Y'],
            'select' => ['CODE', 'NAME'],
            'order' => ['SORT' => 'ASC', 'NAME' => 'ASC'],
            'limit' => 50,
        ]);
        while ($row = $rows->fetch()) {
            $code = (string) ($row['CODE'] ?? '');
            if (preg_match('/^[a-z0-9-]+$/', $code) !== 1) {
                continue;
            }
            $elements[$code] = (string) $row['NAME'];
        }
    }
}

$defaults = ['profsoyuz', 'brsm', 'belaya-rus', 'bszh', 'veterany'];
$parameters = [
    'LIST_URL' => [
        'PARENT' => 'BASE',
        'NAME' => GetMessage('BELVEB_UNIONS_HOME_LIST_URL'),
        'TYPE' => 'STRING',
        'DEFAULT' => '/resources/obedineniya/',
    ],
];
for ($index = 1; $index <= 5; $index++) {
    $parameters['CODE_' . $index] = [
        'PARENT' => 'BASE',
        'NAME' => GetMessage('BELVEB_UNIONS_HOME_CODE') . ' ' . $index,
        'TYPE' => 'LIST',
        'VALUES' => $elements,
        'ADDITIONAL_VALUES' => 'Y',
        'DEFAULT' => $defaults[$index - 1],
    ];
}

$arComponentParameters = [
    'PARAMETERS' => $parameters,
];
