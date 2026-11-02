<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Booking\View\ScreenData;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

class BelvebBookingRoomComponent extends CBitrixComponent
{
    public function executeComponent(): void
    {
        if (!Loader::includeModule('belveb.booking')) {
            Loc::loadMessages(__FILE__);
            ShowError((string) Loc::getMessage('BELVEB_BOOKING_MODULE_MISSING'));

            return;
        }

        $code = (string) ($this->arParams['ROOM_CODE'] ?? '');
        $state = ScreenData::open()->pages()->room($code);
        if (!$state['found']) {
            if (!defined('ERROR_404')) {
                define('ERROR_404', 'Y');
            }
            \CHTTP::SetStatus('404 Not Found');
        }

        $this->arResult = $state;
        $this->includeComponentTemplate();
    }
}
