<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Booking\View\ScreenData;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

class BelvebBookingMyComponent extends CBitrixComponent
{
    public function executeComponent(): void
    {
        if (!Loader::includeModule('belveb.booking')) {
            Loc::loadMessages(__FILE__);
            ShowError((string) Loc::getMessage('BELVEB_BOOKING_MODULE_MISSING'));

            return;
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $this->arResult = ScreenData::open()->pages()->my($page);
        $this->includeComponentTemplate();
    }
}
