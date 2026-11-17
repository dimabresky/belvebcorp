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
        \CIBlock::SetFields($iblockId, [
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
        ]);

        $result = \CIBlockElement::GetList(
            ['ID' => 'ASC'],
            [
                'IBLOCK_ID' => $iblockId,
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            false,
            ['ID', 'PREVIEW_TEXT_TYPE', 'DETAIL_TEXT_TYPE']
        );
        if (!is_object($result)) {
            return;
        }

        $element = new \CIBlockElement();
        while ($row = $result->Fetch()) {
            if (!is_array($row)) {
                continue;
            }
            if ((string) ($row['PREVIEW_TEXT_TYPE'] ?? '') === 'html' && (string) ($row['DETAIL_TEXT_TYPE'] ?? '') === 'html') {
                continue;
            }
            $updated = $element->Update((int) $row['ID'], [
                'PREVIEW_TEXT_TYPE' => 'html',
                'DETAIL_TEXT_TYPE' => 'html',
            ]);
            if (!$updated) {
                throw new RuntimeException('Text type was not updated. ' . $element->LAST_ERROR);
            }
        }
    }
}
