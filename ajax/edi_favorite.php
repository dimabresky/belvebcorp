<?php

// Access: authenticated Bitrix users. POST is required.
// The file must be a DOCUMENTS value of an active EDI element. Only the current user's library row changes.

define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);
define('PUBLIC_AJAX_MODE', true);
define('BX_SECURITY_SHOW_MESSAGE', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\AjaxAccessEvents;
use Belveb\Doc\LibraryService;
use Belveb\EdiIblockInstaller;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Context;
use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;

AjaxAccessEvents::denyUnlessAuthorized();

header('Content-Type: application/json; charset=UTF-8');

$request = Context::getCurrent()->getRequest();
if (!$request->isPost() || !check_bitrix_sessid()) {
    http_response_code(403);
    echo Json::encode(['error' => 'forbidden']);
    die();
}

$fileRaw = $request->getPost('fileId');
$elementRaw = $request->getPost('elementId');
$valid = static function ($raw): bool {
    return !is_array($raw) && !is_object($raw) && is_scalar($raw) && preg_match('/^[1-9][0-9]{0,9}$/', (string) $raw) === 1;
};

if ((string) $request->getPost('action') === 'state') {
    $fileList = is_array($fileRaw) ? $fileRaw : [];
    $elementList = is_array($elementRaw) ? $elementRaw : [];
    if ($fileList === [] || count($fileList) !== count($elementList) || count($fileList) > 100) {
        http_response_code(400);
        echo Json::encode(['error' => 'invalid']);
        die();
    }

    $byElement = [];
    foreach ($fileList as $index => $rawFileId) {
        $rawElementId = $elementList[$index];
        if (!$valid($rawFileId) || !$valid($rawElementId)) {
            http_response_code(400);
            echo Json::encode(['error' => 'invalid']);
            die();
        }
        $byElement[(int) $rawElementId][(int) $rawFileId] = true;
    }

    if (!Loader::includeModule('iblock')) {
        http_response_code(503);
        echo Json::encode(['error' => 'unavailable']);
        die();
    }

    $iblock = IblockTable::getList([
        'filter' => [
            '=CODE' => EdiIblockInstaller::IBLOCK_CODE,
            '=IBLOCK_TYPE_ID' => EdiIblockInstaller::TYPE_ID,
            '=ACTIVE' => 'Y',
        ],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    $iblockId = is_array($iblock) ? (int) $iblock['ID'] : 0;
    $owned = [];
    if ($iblockId > 0) {
        $elements = CIBlockElement::GetList(
            [],
            [
                'ID' => array_keys($byElement),
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
            ],
            false,
            false,
            ['ID']
        );
        while ($element = $elements->Fetch()) {
            $elementId = (int) ($element['ID'] ?? 0);
            $rows = CIBlockElement::GetProperty($iblockId, $elementId, ['sort' => 'asc'], ['CODE' => 'DOCUMENTS']);
            while (is_object($rows) && ($row = $rows->Fetch())) {
                $fileId = (int) ($row['VALUE'] ?? 0);
                if ($fileId > 0 && isset($byElement[$elementId][$fileId])) {
                    $owned[$fileId] = $fileId;
                }
            }
        }
    }

    $favoriteIds = array_keys(LibraryService::siteFavoriteIds(LibraryService::userId(), array_values($owned)));
    echo Json::encode(['fileId' => $favoriteIds]);
    die();
}
if (!$valid($fileRaw) || !$valid($elementRaw)) {
    http_response_code(400);
    echo Json::encode(['error' => 'invalid']);
    die();
}

$fileId = (int) $fileRaw;
$elementId = (int) $elementRaw;
$userId = LibraryService::userId();

if (!Loader::includeModule('iblock')) {
    http_response_code(503);
    echo Json::encode(['error' => 'unavailable']);
    die();
}

$iblock = IblockTable::getList([
    'filter' => [
        '=CODE' => EdiIblockInstaller::IBLOCK_CODE,
        '=IBLOCK_TYPE_ID' => EdiIblockInstaller::TYPE_ID,
        '=ACTIVE' => 'Y',
    ],
    'select' => ['ID'],
    'limit' => 1,
])->fetch();
$iblockId = is_array($iblock) ? (int) $iblock['ID'] : 0;
$element = $iblockId > 0
    ? CIBlockElement::GetList(
        [],
        ['ID' => $elementId, 'IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y'],
        false,
        ['nTopCount' => 1],
        ['ID']
    )->Fetch()
    : false;

$ownsFile = false;
if (is_array($element)) {
    $rows = CIBlockElement::GetProperty($iblockId, $elementId, ['sort' => 'asc'], ['CODE' => 'DOCUMENTS']);
    while (is_object($rows) && ($row = $rows->Fetch())) {
        if ((int) ($row['VALUE'] ?? 0) === $fileId) {
            $ownsFile = true;
            break;
        }
    }
}

if (!$ownsFile) {
    http_response_code(404);
    echo Json::encode(['error' => 'not_found']);
    die();
}

$on = (string) $request->getPost('on');
if ($on !== 'Y' && $on !== 'N') {
    http_response_code(400);
    echo Json::encode(['error' => 'invalid']);
    die();
}
$result = LibraryService::pinSite($userId, $fileId, $iblockId, $elementId, $on === 'Y');
if (isset($result['error'])) {
    $error = (string) $result['error'];
    if ($error === 'missing') {
        http_response_code(404);
        echo Json::encode(['error' => 'not_found']);
        die();
    }
    if ($error === 'forbidden') {
        http_response_code(403);
        echo Json::encode(['error' => 'forbidden']);
        die();
    }
    http_response_code($error === 'unavailable' ? 503 : 500);
    echo Json::encode(['error' => $error === 'unavailable' ? 'unavailable' : 'failed']);
    die();
}

echo Json::encode([
    'fileId' => $fileId,
    'elementId' => $elementId,
    'favorite' => ($result['favorite'] ?? false) === true,
]);
die();
