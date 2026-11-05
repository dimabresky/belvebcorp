<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

class BelvebResourcePromo extends CBitrixComponent
{
    public function executeComponent(): void
    {
        $theme = (string) ($this->arParams['THEME'] ?? 'hero');
        if (!in_array($theme, ['hero', 'strip', 'qr'], true)) {
            $theme = 'hero';
        }

        $this->arResult = [
            'THEME' => $theme,
            'BADGE' => $this->plain('BADGE', 80),
            'TITLE' => $this->plain('TITLE', 180),
            'ACCENT' => $this->plain('ACCENT', 20),
            'TEXT' => $this->plain('TEXT', 400),
            'VALUE' => $this->plain('VALUE', 80),
            'ASIDE' => $this->plain('ASIDE', 300),
            'BUTTON_TEXT' => $this->plain('BUTTON_TEXT', 40),
            'BUTTON_LINK' => $this->url('BUTTON_LINK'),
            'IMAGE' => $this->asset('IMAGE'),
            'ICON' => $this->asset('ICON'),
            'ASIDE_ICON' => $this->asset('ASIDE_ICON'),
            'QR' => $this->asset('QR'),
        ];
        $this->includeComponentTemplate();
    }

    private function plain(string $key, int $limit): string
    {
        return mb_substr(trim((string) ($this->arParams[$key] ?? '')), 0, $limit);
    }

    private function asset(string $key): string
    {
        $value = trim((string) ($this->arParams[$key] ?? ''));
        if ($value === '' || str_contains($value, '..') || preg_match('#^/(?!/)[A-Za-z0-9_./-]+$#', $value) !== 1) {
            return '';
        }

        return $value;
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
