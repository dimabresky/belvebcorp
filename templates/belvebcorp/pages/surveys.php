<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

$APPLICATION->SetTitle((string) GetMessage('BELVEB_SURVEYS_PAGE_TITLE'));

$page = (string) ($_REQUEST['SURVEY_PAGE'] ?? 'list');
if ($page !== 'form' && $page !== 'result') {
    $page = 'list';
}

$APPLICATION->IncludeComponent(
    'belveb:surveys',
    '',
    [
        'VOTE_ID' => (int) ($_REQUEST['VOTE_ID'] ?? 0),
        'PAGE' => $page,
        'LIST_PAGE' => max(1, (int) ($_GET['PAGEN_1'] ?? 1)),
        'TAB' => (($_GET['tab'] ?? '') === 'done') ? 'done' : 'active',
        'SAVED' => (($_GET['saved'] ?? '') === '1') ? 'Y' : 'N',
    ],
    false
);
