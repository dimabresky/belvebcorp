<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Localization\Loc;

class BelvebNotFoundComponent extends CBitrixComponent
{
    public function executeComponent(): void
    {
        Loc::loadMessages(__FILE__);
        $code = $this->plain('CODE', 12);
        if ($code === '') {
            $code = (string) GetMessage('BELVEB_NOTFOUND_CODE');
        }
        $title = $this->plain('TITLE', 120);
        if ($title === '') {
            $title = (string) GetMessage('BELVEB_NOTFOUND_TITLE');
        }
        $text = $this->plain('TEXT', 500);
        if ($text === '') {
            $text = (string) GetMessage('BELVEB_NOTFOUND_TEXT');
        }
        $button = $this->plain('BUTTON_TEXT', 80);
        if ($button === '') {
            $button = (string) GetMessage('BELVEB_NOTFOUND_BUTTON');
        }
        $link = $this->url('BUTTON_LINK');
        if ($link === '') {
            $link = '/';
        }

        $this->arResult = [
            'CODE' => $code,
            'TITLE' => $title,
            'TEXT' => $text,
            'BUTTON_TEXT' => $button,
            'BUTTON_LINK' => $link,
        ];
        $this->includeComponentTemplate();
    }

    private function plain(string $key, int $limit): string
    {
        return mb_substr(trim((string) ($this->arParams[$key] ?? '')), 0, $limit);
    }

    private function url(string $key): string
    {
        $value = trim((string) ($this->arParams[$key] ?? ''));
        if (preg_match('~^https?://~i', $value) === 1 || preg_match('~^(#|/(?!/))[A-Za-z0-9_./?&=%-]*$~', $value) === 1) {
            return $value;
        }

        return '';
    }
}
