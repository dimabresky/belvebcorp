<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Loc::loadMessages(dirname(__DIR__, 2) . '/class.php');

global $USER;
$authorized = is_object($USER) && $USER->IsAuthorized();
if (!$authorized) {
    Extension::load('ui.vue3');
}

$keys = [
    'BELVEB_DEPARTMENTS_SEARCH',
    'BELVEB_DEPARTMENTS_SEARCH_LABEL',
    'BELVEB_DEPARTMENTS_RESET',
    'BELVEB_DEPARTMENTS_CHIPS_LABEL',
    'BELVEB_DEPARTMENTS_EMPTY',
    'BELVEB_DEPARTMENTS_EMPTY_RESET',
    'BELVEB_DEPARTMENTS_LOAD_ERROR',
    'BELVEB_DEPARTMENTS_LOAD_ERROR_TEXT',
    'BELVEB_DEPARTMENTS_RETRY',
    'BELVEB_DEPARTMENTS_MISSING',
    'BELVEB_DEPARTMENTS_TREE_LABEL',
    'BELVEB_DEPARTMENTS_TREE_SEARCH',
    'BELVEB_DEPARTMENTS_TREE_SEARCH_LABEL',
    'BELVEB_DEPARTMENTS_TREE_EMPTY',
    'BELVEB_DEPARTMENTS_TABS_LABEL',
    'BELVEB_DEPARTMENTS_TAB_INFO',
    'BELVEB_DEPARTMENTS_TAB_EMPLOYEES',
    'BELVEB_DEPARTMENTS_TAB_DOCUMENTS',
    'BELVEB_DEPARTMENTS_ABOUT',
    'BELVEB_DEPARTMENTS_INFO_EMPTY',
    'BELVEB_DEPARTMENTS_EMPLOYEES_EMPTY',
    'BELVEB_DEPARTMENTS_DOCUMENTS_SEARCH',
    'BELVEB_DEPARTMENTS_DOCUMENTS_SEARCH_LABEL',
    'BELVEB_DEPARTMENTS_DOCUMENTS_EMPTY',
    'BELVEB_DEPARTMENTS_DOCUMENTS_NONE',
    'BELVEB_DEPARTMENTS_DOCUMENTS_NAME',
    'BELVEB_DEPARTMENTS_DOCUMENTS_DATE',
    'BELVEB_DEPARTMENTS_DOCUMENTS_ACTIONS',
    'BELVEB_DEPARTMENTS_DOWNLOAD',
    'BELVEB_DEPARTMENTS_FAVORITE',
    'BELVEB_DEPARTMENTS_FAVORITE_ON',
    'BELVEB_DEPARTMENTS_FAVORITE_ADDED',
    'BELVEB_DEPARTMENTS_FAVORITE_REMOVED',
    'BELVEB_DEPARTMENTS_PHONE',
    'BELVEB_DEPARTMENTS_EMAIL',
    'BELVEB_DEPARTMENTS_OPEN_PERSON',
    'BELVEB_DEPARTMENTS_ERROR_FORBIDDEN',
    'BELVEB_DEPARTMENTS_ERROR_UNAVAILABLE',
    'BELVEB_DEPARTMENTS_ERROR_DOWNLOAD',
    'BELVEB_DEPARTMENTS_ERROR_MISSING',
];
$messages = [];
foreach ($keys as $key) {
    $messages[$key] = (string) Loc::getMessage($key);
}

$state = is_array($arResult['STATE'] ?? null) ? $arResult['STATE'] : [];
$payload = [
    'state' => $state,
    'images' => '/local/components/belveb/vacancies/templates/.default/images/',
    'star' => '/local/components/belveb/doc.favorites/templates/.default/images/star.svg',
    'starOff' => '/local/components/belveb/departments/templates/.default/images/star-off.svg',
    'downloadUrl' => (string) ($arResult['DOWNLOAD_URL'] ?? ''),
];
?>
<script>
BX.message(<?= Json::encode($messages) ?>);
</script>
<div id="departments-root" class="mt-[30px] w-full min-w-0">
    <div class="h-[240px] rounded-[20px] border border-muted-soft bg-surface departments-skel" aria-hidden="true"></div>
</div>
<script type="application/json" id="departments-state"><?= Json::encode($payload) ?></script>
<?php
include __DIR__ . '/ui/page.php';
include __DIR__ . '/ui/search.php';
include __DIR__ . '/ui/landing.php';
include __DIR__ . '/ui/tree.php';
include __DIR__ . '/ui/tabs.php';
include __DIR__ . '/ui/head.php';
include __DIR__ . '/ui/people.php';
include __DIR__ . '/ui/documents.php';
include __DIR__ . '/ui/states.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/avatar.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/choice-chips.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/people/person-card.php';
