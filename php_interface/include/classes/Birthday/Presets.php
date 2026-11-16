<?php

namespace Belveb\Birthday;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

/**
 * Ready-made greeting texts. The chip label and the inserted text are separate phrases.
 */
final class Presets
{
    public const LIST = [
        'birthday',
        'happiness',
        'success',
        'joy',
        'kindness',
    ];

    /**
     * @return list<array{code: string, label: string, text: string}>
     */
    public static function forClient(): array
    {
        $items = [];
        foreach (self::LIST as $code) {
            $key = 'BELVEB_BIRTHDAY_PRESET_' . strtoupper($code);
            $items[] = [
                'code' => $code,
                'label' => (string) Loc::getMessage($key . '_LABEL'),
                'text' => (string) Loc::getMessage($key . '_TEXT'),
            ];
        }

        return $items;
    }
}
