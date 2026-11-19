<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\CommitteesIblockInstaller;
use Belveb\RichText;
use Bitrix\Main\Loader;

class BelvebCommitteesComponent extends CBitrixComponent
{
    public function executeComponent(): void
    {
        $this->arResult = ['IBLOCK_ID' => 0, 'ITEMS' => []];
        if (Loader::includeModule('iblock')) {
            $iblockId = $this->iblockId();
            $this->arResult['IBLOCK_ID'] = $iblockId;
            $this->arResult['ITEMS'] = $this->items($iblockId);
        }
        $this->includeComponentTemplate();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function items(int $iblockId): array
    {
        if ($iblockId <= 0) {
            return [];
        }

        $items = [];
        $sections = \CIBlockSection::GetList(
            ['SORT' => 'ASC', 'ID' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'CHECK_PERMISSIONS' => 'N'],
            false,
            ['ID', 'NAME', 'DESCRIPTION', 'DESCRIPTION_TYPE', 'UF_REGULATION', 'UF_MINUTES', 'UF_SCHEDULE']
        );
        $number = 0;
        while ($section = $sections->Fetch()) {
            $number++;
            $sectionId = (int) $section['ID'];
            $chairs = [];
            $members = [];
            $elements = \CIBlockElement::GetList(
                ['SORT' => 'ASC', 'ID' => 'ASC'],
                [
                    'IBLOCK_ID' => $iblockId,
                    'SECTION_ID' => $sectionId,
                    'INCLUDE_SUBSECTIONS' => 'N',
                    'ACTIVE' => 'Y',
                    'CHECK_PERMISSIONS' => 'N',
                ],
                false,
                false,
                ['ID', 'IBLOCK_ID', 'IBLOCK_SECTION_ID', 'NAME', 'PREVIEW_PICTURE', 'PROPERTY_POST', 'PROPERTY_PHONE', 'PROPERTY_EMAIL', 'PROPERTY_CHAIRMAN']
            );
            while ($element = $elements->Fetch()) {
                $person = $this->person($element);
                if ((int) ($element['PROPERTY_CHAIRMAN_ENUM_ID'] ?? 0) > 0) {
                    $chairs[] = $person;
                } else {
                    $members[] = $person;
                }
            }
            $description = (string) ($section['DESCRIPTION'] ?? '');
            if ((string) ($section['DESCRIPTION_TYPE'] ?? '') === 'html') {
                $description = RichText::clean($description);
            } else {
                $description = nl2br(htmlspecialcharsbx($description), false);
            }
            $sectionLinks = $this->editLinks($iblockId, 0, $sectionId);
            $items[] = [
                'ID' => $sectionId,
                'EDIT' => $sectionLinks['EDIT'],
                'DELETE' => $sectionLinks['DELETE'],
                'NUMBER' => str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'NAME' => (string) $section['NAME'],
                'DESCRIPTION' => $description,
                'CHAIRS' => $chairs,
                'MEMBERS' => $members,
                'FILES' => [
                    ['CODE' => 'regulation', 'SRC' => $this->publicFile((int) ($section['UF_REGULATION'] ?? 0))],
                    ['CODE' => 'minutes', 'SRC' => $this->publicFile((int) ($section['UF_MINUTES'] ?? 0))],
                    ['CODE' => 'schedule', 'SRC' => $this->publicFile((int) ($section['UF_SCHEDULE'] ?? 0))],
                ],
            ];
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $element
     * @return array{ID: int, EDIT: string, DELETE: string, NAME: string, POST: string, PHONE: string, PHONE_HREF: string, EMAIL: string, PHOTO: string}
     */
    private function person(array $element): array
    {
        $phone = trim((string) ($element['PROPERTY_PHONE_VALUE'] ?? ''));
        $phoneHref = '';
        if (preg_match('/^\+?[0-9][0-9\s().-]{5,30}$/', $phone) === 1) {
            $phoneHref = 'tel:' . preg_replace('/[^\d+]/', '', $phone);
        }
        $email = trim((string) ($element['PROPERTY_EMAIL_VALUE'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $email = '';
        }
        $photo = '';
        $pictureId = (int) ($element['PREVIEW_PICTURE'] ?? 0);
        if ($pictureId > 0) {
            $resized = \CFile::ResizeImageGet($pictureId, ['width' => 170, 'height' => 170], BX_RESIZE_IMAGE_EXACT, true);
            $src = is_array($resized) ? (string) ($resized['src'] ?? '') : '';
            if (preg_match('#^/upload/[A-Za-z0-9_./-]+$#', $src) === 1) {
                $photo = $src;
            }
        }

        $elementId = (int) ($element['ID'] ?? 0);
        $links = $this->editLinks((int) ($element['IBLOCK_ID'] ?? 0), $elementId, (int) ($element['IBLOCK_SECTION_ID'] ?? 0));

        return [
            'ID' => $elementId,
            'EDIT' => $links['EDIT'],
            'DELETE' => $links['DELETE'],
            'NAME' => (string) ($element['NAME'] ?? ''),
            'POST' => trim((string) ($element['PROPERTY_POST_VALUE'] ?? '')),
            'PHONE' => $phoneHref !== '' ? $phone : '',
            'PHONE_HREF' => $phoneHref,
            'EMAIL' => $email,
            'PHOTO' => $photo,
        ];
    }

    /**
     * @return array{EDIT: string, DELETE: string}
     */
    private function editLinks(int $iblockId, int $elementId, int $sectionId): array
    {
        $empty = ['EDIT' => '', 'DELETE' => ''];
        if ($iblockId <= 0 || ($elementId <= 0 && $sectionId <= 0)) {
            return $empty;
        }
        global $APPLICATION;
        if (!is_object($APPLICATION) || !$APPLICATION->GetShowIncludeAreas()) {
            return $empty;
        }
        $buttons = \CIBlock::GetPanelButtons($iblockId, $elementId, $sectionId, ['SESSID' => false]);
        $edit = is_array($buttons['edit'] ?? null) ? $buttons['edit'] : [];
        if ($elementId > 0) {
            return [
                'EDIT' => (string) ($edit['edit_element']['ACTION_URL'] ?? ''),
                'DELETE' => (string) ($edit['delete_element']['ACTION_URL'] ?? ''),
            ];
        }

        return [
            'EDIT' => (string) ($edit['edit_section']['ACTION_URL'] ?? ''),
            'DELETE' => (string) ($edit['delete_section']['ACTION_URL'] ?? ''),
        ];
    }

    private function publicFile(int $fileId): string
    {
        if ($fileId <= 0) {
            return '';
        }
        $row = \CFile::GetFileArray($fileId);
        if (!is_array($row)) {
            return '';
        }
        $src = (string) ($row['SRC'] ?? '');
        $extension = strtolower(pathinfo($src, PATHINFO_EXTENSION));
        if (
            preg_match('#^/upload/[A-Za-z0-9_./-]+$#', $src) !== 1
            || !in_array($extension, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods'], true)
        ) {
            return '';
        }

        return $src;
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => CommitteesIblockInstaller::TYPE_ID,
            'CODE' => CommitteesIblockInstaller::IBLOCK_CODE,
            'ACTIVE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();

        return is_array($found) ? (int) $found['ID'] : 0;
    }
}
