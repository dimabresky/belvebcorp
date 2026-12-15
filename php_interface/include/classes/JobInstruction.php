<?php

namespace Belveb;

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

/**
 * Reads a job-instructions element stored in UF_JOB_INSTRUCTION.
 * The profile card keeps every field. The directory uses the short summary.
 */
final class JobInstruction
{
    /**
     * @return array{missing: bool, item: array{NAME: string, TEXT: string, HTML: string, VERSION: string, APPROVED: string, APPROVED_BY: string, ACKNOWLEDGED: string, FILE: string, META: string}|null}
     */
    public static function resolve(mixed $link): array
    {
        $id = self::linkId($link);
        if ($id < 1) {
            return ['missing' => false, 'item' => null];
        }
        $iblockId = self::iblockId();
        if ($iblockId < 1) {
            return ['missing' => true, 'item' => null];
        }

        $result = \CIBlockElement::GetList(
            [],
            [
                'ID' => $id,
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
                'CHECK_PERMISSIONS' => self::iblockPermissionsFlag(),
            ],
            false,
            ['nTopCount' => 1],
            [
                'ID',
                'NAME',
                'PREVIEW_TEXT',
                'DETAIL_TEXT',
                'PROPERTY_' . JobInstructionsIblockInstaller::VERSION_CODE,
                'PROPERTY_' . JobInstructionsIblockInstaller::APPROVED_DATE_CODE,
                'PROPERTY_' . JobInstructionsIblockInstaller::APPROVED_BY_CODE,
                'PROPERTY_' . JobInstructionsIblockInstaller::ACKNOWLEDGED_DATE_CODE,
                'PROPERTY_' . JobInstructionsIblockInstaller::FILE_CODE,
            ]
        );
        $row = is_object($result) ? $result->Fetch() : false;
        if (!is_array($row)) {
            return ['missing' => true, 'item' => null];
        }

        return [
            'missing' => false,
            'item' => self::profileItem($row),
        ];
    }

    /**
     * Active elements with a name, keyed by element id. One query for the whole list.
     *
     * @param list<int> $ids
     * @return array<int, array{name: string, version: string, preview: string}>
     */
    public static function summaries(array $ids): array
    {
        $unique = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $unique[$id] = $id;
            }
        }
        if ($unique === []) {
            return [];
        }
        $iblockId = self::iblockId();
        if ($iblockId < 1) {
            return [];
        }

        $result = \CIBlockElement::GetList(
            [],
            [
                'ID' => array_values($unique),
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
                'CHECK_PERMISSIONS' => self::iblockPermissionsFlag(),
            ],
            false,
            false,
            [
                'ID',
                'NAME',
                'PREVIEW_TEXT',
                'PROPERTY_' . JobInstructionsIblockInstaller::VERSION_CODE,
            ]
        );
        if (!is_object($result)) {
            return [];
        }

        $map = [];
        while ($row = $result->Fetch()) {
            if (!is_array($row)) {
                continue;
            }
            $summary = self::summary($row);
            $id = (int) ($row['ID'] ?? 0);
            if ($summary === null || $id < 1) {
                continue;
            }
            $map[$id] = $summary;
        }

        return $map;
    }

    /**
     * @param array<string, mixed> $row
     * @return array{name: string, version: string, preview: string}|null
     */
    public static function summary(array $row): ?array
    {
        $name = self::text($row['NAME'] ?? '');
        if ($name === '') {
            return null;
        }

        return [
            'name' => $name,
            'version' => self::propertyText($row, JobInstructionsIblockInstaller::VERSION_CODE),
            'preview' => self::previewText(self::text($row['PREVIEW_TEXT'] ?? '')),
        ];
    }

    /**
     * @param array{name: string, version: string, preview: string}|null $summary
     * @return array{instructionName: string, instructionVersion: string, instructionPreview: string}
     */
    public static function directoryFields(?array $summary): array
    {
        if ($summary === null || $summary['name'] === '') {
            return [
                'instructionName' => '',
                'instructionVersion' => '',
                'instructionPreview' => '',
            ];
        }

        return [
            'instructionName' => $summary['name'],
            'instructionVersion' => $summary['version'],
            'instructionPreview' => $summary['preview'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array{NAME: string, TEXT: string, HTML: string, VERSION: string, APPROVED: string, APPROVED_BY: string, ACKNOWLEDGED: string, FILE: string, META: string}
     */
    public static function profileItem(array $row): array
    {
        $name = self::text($row['NAME'] ?? '');
        $version = self::propertyText($row, JobInstructionsIblockInstaller::VERSION_CODE);
        $approved = self::date(self::propertyText($row, JobInstructionsIblockInstaller::APPROVED_DATE_CODE));
        $acknowledged = self::date(self::propertyText($row, JobInstructionsIblockInstaller::ACKNOWLEDGED_DATE_CODE));

        return [
            'NAME' => $name,
            'TEXT' => self::text($row['PREVIEW_TEXT'] ?? ''),
            'HTML' => RichText::clean((string) ($row['DETAIL_TEXT'] ?? '')),
            'VERSION' => $version,
            'APPROVED' => $approved,
            'APPROVED_BY' => self::propertyText($row, JobInstructionsIblockInstaller::APPROVED_BY_CODE),
            'ACKNOWLEDGED' => $acknowledged,
            'FILE' => self::file($row),
            'META' => self::meta($name, $version, $approved),
        ];
    }

    public static function linkId(mixed $value): int
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                $id = self::linkId($item);
                if ($id > 0) {
                    return $id;
                }
            }

            return 0;
        }

        return max(0, (int) self::text($value));
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function propertyText(array $row, string $code): string
    {
        $value = $row['PROPERTY_' . $code . '_VALUE'] ?? '';
        if (is_array($value)) {
            $value = $value['TEXT'] ?? $value['VALUE'] ?? reset($value);
        }

        return trim((string) $value);
    }

    public static function date(string $value): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $match) === 1) {
            return $match[3] . '.' . $match[2] . '.' . $match[1];
        }
        if (preg_match('/^(\d{2}\.\d{2}\.\d{4})/', $value, $match) === 1) {
            return $match[1];
        }

        return $value;
    }

    public static function previewText(string $value): string
    {
        $value = preg_replace('/<\s*(script|style)\b[^>]*>.*?<\s*\/\s*\1\s*>/isu', '', $value) ?? $value;
        $value = preg_replace('/<\s*br\s*\/?\s*>/iu', "\n", $value) ?? $value;
        $value = preg_replace('/<\/\s*(p|div|li|h[1-6]|tr)\s*>/iu', "\n", $value) ?? $value;
        $value = strip_tags($value);
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = str_replace("\xc2\xa0", ' ', $value);
        $value = preg_replace("/[ \t]+\n/", "\n", $value) ?? $value;
        $value = preg_replace("/\n{3,}/", "\n\n", $value) ?? $value;
        $lines = [];
        foreach (explode("\n", $value) as $line) {
            $lines[] = trim($line);
        }

        return trim(implode("\n", $lines));
    }

    public static function publicPath(string $src): string
    {
        if ($src === '' || str_contains($src, '..') || preg_match('/[\r\n]/', $src) === 1) {
            return '';
        }

        return $src;
    }

    /**
     * @return array{path: string, name: string, type: string}|null
     */
    public static function filePayload(mixed $link): ?array
    {
        $id = self::linkId($link);
        if ($id < 1) {
            return null;
        }
        $iblockId = self::iblockId();
        if ($iblockId < 1) {
            return null;
        }

        $result = \CIBlockElement::GetList(
            [],
            [
                'ID' => $id,
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
                'CHECK_PERMISSIONS' => self::iblockPermissionsFlag(),
            ],
            false,
            ['nTopCount' => 1],
            [
                'ID',
                'PROPERTY_' . JobInstructionsIblockInstaller::FILE_CODE,
            ]
        );
        $row = is_object($result) ? $result->Fetch() : false;
        if (!is_array($row)) {
            return null;
        }

        $fileId = self::fileId($row);
        if ($fileId < 1) {
            return null;
        }

        $file = \CFile::GetFileArray($fileId);
        if (!is_array($file)) {
            return null;
        }

        $path = (string) ($file['SRC'] ?? '');
        if ($path === '') {
            return null;
        }

        $absolute = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '') . $path;
        if ($absolute === '' || !is_file($absolute)) {
            return null;
        }

        $name = (string) ($file['ORIGINAL_NAME'] ?? $file['FILE_NAME'] ?? 'instruction.pdf');
        $type = (string) ($file['CONTENT_TYPE'] ?? 'application/octet-stream');

        return [
            'path' => $absolute,
            'name' => $name,
            'type' => $type !== '' ? $type : 'application/octet-stream',
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function file(array $row): string
    {
        $value = $row['PROPERTY_' . JobInstructionsIblockInstaller::FILE_CODE . '_VALUE'] ?? 0;
        if (is_array($value)) {
            $value = $value['ID'] ?? $value['VALUE'] ?? 0;
        }
        $id = (int) $value;
        if ($id < 1) {
            return '';
        }

        $src = (string) \CFile::GetPath($id);

        return self::publicPath($src);
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function fileId(array $row): int
    {
        $value = $row['PROPERTY_' . JobInstructionsIblockInstaller::FILE_CODE . '_VALUE'] ?? 0;
        if (is_array($value)) {
            $value = $value['ID'] ?? $value['VALUE'] ?? 0;
        }

        return max(0, (int) $value);
    }

    private static function meta(string $name, string $version, string $approved): string
    {
        $parts = [];
        if ($name !== '') {
            $by = Loc::getMessage('BELVEB_PROFILE_INSTRUCTION_LINE_BY', ['#NAME#' => $name]);
            if (is_string($by) && $by !== '') {
                $parts[] = $by;
            }
        }

        $tail = [];
        if ($version !== '') {
            $label = Loc::getMessage('BELVEB_PROFILE_INSTRUCTION_LINE_VERSION', ['#VERSION#' => $version]);
            if (is_string($label) && $label !== '') {
                $tail[] = $label;
            }
        }
        if ($approved !== '') {
            $label = Loc::getMessage('BELVEB_PROFILE_INSTRUCTION_LINE_FROM', ['#DATE#' => $approved]);
            if (is_string($label) && $label !== '') {
                $tail[] = $label;
            }
        }
        if ($tail !== []) {
            $parts[] = implode(' ', $tail);
        }

        return implode(' · ', $parts);
    }

    /**
     * Profile and directory show instructions to any signed-in colleague even when
     * the job_instructions iblock has no R for the employer group. Guests keep Y.
     */
    public static function authorizedViewerMayRead(): bool
    {
        global $USER;

        return is_object($USER) && $USER->IsAuthorized() === true;
    }

    private static function iblockPermissionsFlag(): string
    {
        return self::authorizedViewerMayRead() ? 'N' : 'Y';
    }

    private static function iblockId(): int
    {
        if (!Loader::includeModule('iblock')) {
            return 0;
        }

        $row = IblockTable::getList([
            'filter' => [
                '=IBLOCK_TYPE_ID' => JobInstructionsIblockInstaller::TYPE_ID,
                '=CODE' => JobInstructionsIblockInstaller::IBLOCK_CODE,
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? (int) $row['ID'] : 0;
    }

    private static function text(mixed $value): string
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        return trim((string) $value);
    }
}
