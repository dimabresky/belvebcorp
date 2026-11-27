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
        $raw = $this->arParams['DOCUMENT'] ?? '';
        if (!is_string($raw) || $raw === '') {
            return '';
        }
        $path = str_replace('\\', '/', $raw);
        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        return $this->localPdf($path) ? $path . '#navpanes=1' : '';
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
        $src = (string) ($file['SRC'] ?? '');
        if (!$this->localPdf($src)) {
            return '';
        }

        return $src . '#navpanes=1';
    }

    private function localPdf(string $src): bool
    {
        if (preg_match('#^/(?:upload|about/chronicle)/[A-Za-z0-9_./-]+\.pdf$#', $src) !== 1 || str_contains($src, '..')) {
            return false;
        }
        $path = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '') . $src;

        return $path !== $src && is_file($path);
    }
}
