<?php

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';

/** @global CMain $APPLICATION */
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);
$APPLICATION->SetTitle((string) Loc::getMessage('BELVEB_BOOKING_PAGE_TITLE'));

$APPLICATION->IncludeComponent(
    'belveb:booking',
    '',
    [
        'SEF_FOLDER' => '/booking/',
    ],
    false
);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
