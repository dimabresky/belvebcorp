<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

class BelvebResourceBanner extends CBitrixComponent
{
    public function executeComponent(): void
    {
        $theme = (string) ($this->arParams['THEME'] ?? 'plain');
        if ($theme !== 'gradient' && $theme !== 'solid') {
            $theme = 'plain';
        }

        $this->arResult = [
            'THEME' => $theme,
            'BADGE' => $this->plain('BADGE', 80),
            'TITLE' => $this->plain('TITLE', 160),
            'TEXT' => $this->plain('TEXT', 500),
            'IMAGE' => $this->asset('IMAGE'),
            'BUTTON_TEXT' => $this->plain('BUTTON_TEXT', 40),
            'BUTTON_LINK' => $this->url('BUTTON_LINK'),
        ];
        $this->includeComponentTemplate();
    }

    private function plain(string $key, int $limit): string
    {
        $value = trim((string) ($this->arParams[$key] ?? ''));
        if ($value === '') {
            return '';
        }

        return mb_substr($value, 0, $limit);
    }

    private function asset(string $key): string
    {
        $value = trim((string) ($this->arParams[$key] ?? ''));
        if ($value === '' || str_contains($value, '..') || str_contains($value, "\0")) {
            return '';
        }
        if (preg_match('#^/[A-Za-z0-9_./-]+$#', $value) !== 1) {
            return '';
        }

        return $value;
    }

    private function url(string $key): string
    {
        $value = trim((string) ($this->arParams[$key] ?? ''));
        if (preg_match('#^https?://#i', $value) === 1) {
            return $value;
        }
        if (preg_match('#^/[A-Za-z0-9_./?#=&%-]*$#', $value) === 1) {
            return $value;
        }

        return '';
    }
}
