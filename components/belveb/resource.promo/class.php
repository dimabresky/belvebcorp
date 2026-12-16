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
        $fill = (string) ($this->arParams['FILL'] ?? 'cover');
        if (!in_array($fill, ['cover', 'gradient'], true)) {
            $fill = 'cover';
        }
        $button = (string) ($this->arParams['BUTTON_VARIANT'] ?? 'default');
        if (!in_array($button, ['default', 'white', 'black', 'dark'], true)) {
            $button = 'default';
        }
        $registrationOpen = !array_key_exists('REGISTRATION_OPEN', $this->arParams)
            || (string) $this->arParams['REGISTRATION_OPEN'] === 'Y';
        $badge = $this->plain('BADGE', 80);
        $closed = $this->plain('REGISTRATION_CLOSED', 80);

        $this->arResult = [
            'THEME' => $theme,
            'FILL' => $fill,
            'BUTTON_VARIANT' => $button,
            'TEXT_COLOR' => \Belveb\Landing\Values::color($this->arParams['TEXT_COLOR'] ?? ''),
            'TITLE_COLOR' => \Belveb\Landing\Values::color($this->arParams['TITLE_COLOR'] ?? ''),
            'BACKGROUND' => \Belveb\Landing\Values::paint($this->arParams['BACKGROUND'] ?? ''),
            'BADGE' => $badge,
            'REGISTRATION_OPEN' => $registrationOpen,
            'STATUS' => $registrationOpen ? $badge : $closed,
            'TITLE' => $this->plain('TITLE', 180),
            'ACCENT' => $this->plain('ACCENT', 20),
            'TEXT' => $this->plain($theme === 'qr' ? '~TEXT' : 'TEXT', 1500),
            'VALUE' => $this->plain('VALUE', 80),
            'ASIDE' => $this->plain('ASIDE', 300),
            'BUTTON_TEXT' => $this->plain('BUTTON_TEXT', 40),
            'BUTTON_LINK' => $this->url('BUTTON_LINK'),
            'IMAGE' => $this->asset('IMAGE'),
            'IMAGE_ALT' => $this->plain('IMAGE_ALT', 180),
            'LOGO' => $this->asset('LOGO'),
            'ICON' => $this->asset('ICON'),
            'ASIDE_ICON' => $this->asset('ASIDE_ICON'),
            'QR' => $this->asset('QR'),
        ];
        $this->includeComponentTemplate();
    }

    private function plain(string $key, int $limit): string
    {
        $value = $this->arParams[$key] ?? '';
        if ((string) $value === '' && str_starts_with($key, '~')) {
            $value = $this->arParams[substr($key, 1)] ?? '';
        }

        return mb_substr(trim((string) $value), 0, $limit);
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
