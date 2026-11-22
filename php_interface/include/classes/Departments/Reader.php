<?php

namespace Belveb\Departments;

use Bitrix\Main\Loader;

/**
 * One department card: text, files, heads.
 */
final class Reader
{
    /**
     * @return array<string, mixed>|null
     */
    public static function item(string $key): ?array
    {
        $element = Catalog::find($key);
        if ($element === null) {
            return null;
        }
        $location = $element['location'];
        if ($location !== '' && self::fold($location) === self::fold($element['tag'])) {
            $location = '';
        }

        return [
            'id' => $element['id'],
            'code' => $element['code'],
            'name' => $element['name'],
            'sort' => $element['sort'],
            'active' => true,
            'sectionId' => $element['sectionId'],
            'group' => $element['group'],
            'tag' => $element['tag'],
            'location' => $location,
            'descriptionHtml' => self::description($element['id']),
            'documents' => self::documents($element['fileIds']),
            'heads' => Employees::heads($element['id']),
            'employeeCount' => Employees::count($element['id']),
            'url' => Catalog::url($element),
        ];
    }

    private static function description(int $elementId): string
    {
        $iblockId = Catalog::iblockId();
        if ($iblockId === null || !Loader::includeModule('iblock')) {
            return '';
        }
        $row = \CIBlockElement::GetList(
            [],
            [
                'IBLOCK_ID' => $iblockId,
                'ID' => $elementId,
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            false,
            ['ID', 'DETAIL_TEXT', 'DETAIL_TEXT_TYPE', 'PREVIEW_TEXT', 'PREVIEW_TEXT_TYPE']
        )->Fetch();
        if (!is_array($row)) {
            return '';
        }
        $detail = self::asHtml((string) ($row['DETAIL_TEXT'] ?? ''), (string) ($row['DETAIL_TEXT_TYPE'] ?? ''));
        if ($detail !== '') {
            return $detail;
        }

        return self::asHtml((string) ($row['PREVIEW_TEXT'] ?? ''), (string) ($row['PREVIEW_TEXT_TYPE'] ?? ''));
    }

    private static function asHtml(string $text, string $type): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        if (strtolower($type) !== 'html') {
            $text = nl2br(htmlspecialcharsbx($text), false);
        } else {
            $text = htmlspecialchars_decode($text, ENT_QUOTES | ENT_HTML5);
        }

        return self::sanitize($text);
    }

    private static function sanitize(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        $sanitizer = new \CBXSanitizer();
        $sanitizer->SetLevel(\CBXSanitizer::SECURE_LEVEL_MIDDLE);
        $sanitizer->ApplyDoubleEncode(false);
        $clean = trim($sanitizer->SanitizeHtml($html));
        $plain = html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5);
        $plain = trim(str_replace("\xc2\xa0", '', $plain));

        return $plain === '' ? '' : $clean;
    }

    /**
     * @param list<int> $fileIds
     * @return list<array{id: int, name: string, ext: string, sizeText: string, date: string, url: string}>
     */
    private static function documents(array $fileIds): array
    {
        $documents = [];
        foreach ($fileIds as $fileId) {
            $file = \CFile::GetFileArray($fileId);
            if (!is_array($file)) {
                continue;
            }
            $name = trim((string) ($file['ORIGINAL_NAME'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($file['FILE_NAME'] ?? ''));
            }
            $url = (string) ($file['SRC'] ?? '');
            if ($url === '') {
                $url = (string) \CFile::GetPath($fileId);
            }
            $stamp = (int) MakeTimeStamp((string) ($file['TIMESTAMP_X'] ?? ''));
            $documents[] = [
                'id' => $fileId,
                'name' => $name,
                'ext' => strtolower(pathinfo($name, PATHINFO_EXTENSION)),
                'sizeText' => (string) \CFile::FormatSize((int) ($file['FILE_SIZE'] ?? 0)),
                'date' => $stamp > 0 ? (string) FormatDate('d.m.Y', $stamp) : '',
                'url' => $url,
            ];
        }

        return $documents;
    }

    private static function fold(string $value): string
    {
        return str_replace('ё', 'е', mb_strtolower(trim($value)));
    }
}
