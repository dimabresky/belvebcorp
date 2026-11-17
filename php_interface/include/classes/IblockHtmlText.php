<?php

namespace Belveb;

use RuntimeException;

/**
 * Detail and preview fields start as HTML and can be switched to plain text.
 */
final class IblockHtmlText
{
    public static function ensure(int $iblockId): void
    {
        $fields = \CIBlock::GetFields($iblockId);
        if (!is_array($fields)) {
            throw new RuntimeException('Iblock fields were not loaded.');
        }
        \CIBlock::SetFields($iblockId, array_replace_recursive($fields, [
            'PREVIEW_TEXT_TYPE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => 'html',
            ],
            'PREVIEW_TEXT_TYPE_ALLOW_CHANGE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => 'Y',
            ],
            'DETAIL_TEXT_TYPE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => 'html',
            ],
            'DETAIL_TEXT_TYPE_ALLOW_CHANGE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => 'Y',
            ],
        ]));

        $result = \CIBlockElement::GetList(
            ['ID' => 'ASC'],
            [
                'IBLOCK_ID' => $iblockId,
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            false,
            ['ID', 'PREVIEW_TEXT', 'PREVIEW_TEXT_TYPE', 'DETAIL_TEXT', 'DETAIL_TEXT_TYPE']
        );
        if (!is_object($result)) {
            return;
        }

        $element = new \CIBlockElement();
        while ($row = $result->Fetch()) {
            if (!is_array($row)) {
                continue;
            }
            $update = self::htmlFields($row);
            if ($update === []) {
                continue;
            }
            $updated = $element->Update((int) $row['ID'], $update);
            if (!$updated) {
                throw new RuntimeException('Text type was not updated. ' . $element->LAST_ERROR);
            }
        }
    }

    /**
     * Plain text becomes escaped HTML with line breaks. Empty fields only change type.
     *
     * @param array<string, mixed> $row
     * @return array<string, string>
     */
    private static function htmlFields(array $row): array
    {
        $update = [];
        foreach (['PREVIEW', 'DETAIL'] as $part) {
            if ((string) ($row[$part . '_TEXT_TYPE'] ?? '') === 'html') {
                continue;
            }
            $update[$part . '_TEXT_TYPE'] = 'html';
            $text = (string) ($row[$part . '_TEXT'] ?? '');
            if (trim($text) !== '') {
                $update[$part . '_TEXT'] = '<p>' . nl2br(htmlspecialcharsbx($text), false) . '</p>';
            }
        }

        return $update;
    }
}
