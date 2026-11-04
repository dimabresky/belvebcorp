<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

class BelvebBookingComponent extends CBitrixComponent
{
    public function executeComponent(): void
    {
        [$page, $code] = $this->route();
        $this->arResult['PAGE'] = $page;
        $this->arResult['ROOM_CODE'] = $code;

        $this->includeComponentTemplate($page);
    }

    private function folder(): string
    {
        return '/' . trim((string) ($this->arParams['SEF_FOLDER'] ?? '/booking/'), '/') . '/';
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function route(): array
    {
        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $folder = $this->folder();
        $root = rtrim($folder, '/');
        if ($path !== $root && !str_starts_with($path, $folder)) {
            return ['rooms', ''];
        }

        $relative = trim(substr($path, strlen($root)), '/');
        if ($relative === '' || $relative === 'index.php') {
            return ['rooms', ''];
        }
        if ($relative === 'my') {
            return ['my', ''];
        }

        return ['room', $relative];
    }
}
