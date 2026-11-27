<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\ChronicleIblockInstaller;
use Bitrix\Main\Loader;

class BelvebChronicleComponent extends CBitrixComponent
{
    public function executeComponent(): void
    {
        $this->arResult = $this->load();
        $this->includeComponentTemplate();
    }

    /**
     * @return array{state: string, src: string, title: string}
     */
    private function load(): array
    {
        $title = (string) GetMessage('BELVEB_CHRONICLE_TITLE');
        $empty = [
            'state' => 'empty',
            'src' => '',
            'title' => $title,
        ];
        if (!Loader::includeModule('iblock')) {
            $empty['state'] = 'error';

            return $empty;
        }
        $iblockId = ChronicleIblockInstaller::id();
        if ($iblockId < 1) {
            $empty['state'] = 'error';

            return $empty;
        }

        $element = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            '=XML_ID' => ChronicleIblockInstaller::ELEMENT_XML_ID,
            'ACTIVE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID', 'NAME'])->Fetch();
        if (!is_array($element)) {
            return $empty;
        }
        $name = trim((string) ($element['NAME'] ?? ''));
        if ($name !== '') {
            $empty['title'] = $name;
        }
        $empty['edit'] = $this->editLink($iblockId, (int) $element['ID']);
        $empty['editTitle'] = (string) GetMessage('BELVEB_CHRONICLE_EDIT');

        $src = $this->configuredSrc();
        if ($src === '') {
            $property = \CIBlockElement::GetProperty(
                $iblockId,
                (int) $element['ID'],
                ['sort' => 'asc'],
                ['CODE' => 'DOCUMENT']
            )->Fetch();
            $fileId = is_array($property) ? (int) ($property['VALUE'] ?? 0) : 0;
            $src = $this->pdfSrc($fileId);
        }
        if ($src === '') {
            return $empty;
        }

        return [
            'state' => 'ready',
            'src' => $src,
            'title' => $empty['title'],
            'edit' => $empty['edit'],
            'editTitle' => $empty['editTitle'],
        ];
    }

    private function configuredSrc(): string
    {
        $path = $this->normalizePdfPath($this->arParams['~DOCUMENT'] ?? $this->arParams['DOCUMENT'] ?? '');
        if ($path === '' || !$this->allowedPdf($path)) {
            return '';
        }

        return $path . '#navpanes=1';
    }

    private function editLink(int $iblockId, int $elementId): string
    {
        return '/bitrix/admin/iblock_element_edit.php?' . http_build_query([
            'IBLOCK_ID' => $iblockId,
            'type' => ChronicleIblockInstaller::TYPE_ID,
            'lang' => LANGUAGE_ID,
            'ID' => $elementId,
            'bxpublic' => 'Y',
            'from_module' => 'iblock',
        ]);
    }

    private function pdfSrc(int $fileId): string
    {
        if ($fileId < 1) {
            return '';
        }
        $file = \CFile::GetFileArray($fileId);
        if (!is_array($file)) {
            return '';
        }
        $path = $this->normalizePdfPath((string) ($file['SRC'] ?? ''));
        if ($path === '' || !$this->allowedPdf($path)) {
            return '';
        }

        return $path . '#navpanes=1';
    }

    private function normalizePdfPath(mixed $src): string
    {
        if (!is_string($src)) {
            return '';
        }
        $src = str_replace('\\', '/', trim($src));
        $src = preg_replace('/[#?].*$/', '', $src) ?? '';
        if (preg_match('#^https?://[^/]+(/.*)$#i', $src, $match) === 1) {
            $src = $match[1];
        }
        if ($src !== '' && !str_starts_with($src, '/')) {
            $src = '/' . $src;
        }

        return $src;
    }

    private function allowedPdf(string $src): bool
    {
        if (str_contains($src, '..') || preg_match('#^/(?:upload|about/chronicle)/[A-Za-z0-9_./-]+\.pdf$#i', $src) !== 1) {
            return false;
        }
        $root = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');

        return $root !== '' && is_file($root . $src);
    }
}
