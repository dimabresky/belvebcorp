<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

class BelvebResourceLead extends CBitrixComponent
{
    public function executeComponent(): void
    {
        $raw = str_replace(["\r\n", "\r"], "\n", (string) ($this->arParams['TEXT'] ?? ''));
        $parts = preg_split("/\n\\s*\\n/", trim($raw));
        if (!is_array($parts)) {
            $parts = [];
        }

        $paragraphs = [];
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part === '') {
                continue;
            }
            $paragraphs[] = mb_substr($part, 0, 1000);
            if (count($paragraphs) >= 8) {
                break;
            }
        }

        $this->arResult = [
            'TITLE' => mb_substr(trim((string) ($this->arParams['TITLE'] ?? '')), 0, 120),
            'FIRST' => $paragraphs[0] ?? '',
            'MORE' => array_slice($paragraphs, 1),
            'MORE_LABEL' => mb_substr(trim((string) ($this->arParams['MORE_LABEL'] ?? '')), 0, 40),
            'LESS_LABEL' => mb_substr(trim((string) ($this->arParams['LESS_LABEL'] ?? '')), 0, 40),
        ];
        $this->includeComponentTemplate();
    }
}
