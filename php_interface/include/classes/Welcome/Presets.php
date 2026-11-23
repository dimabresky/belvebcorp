<?php

namespace Belveb\Welcome;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

/**
 * Ready-made welcome texts. The chip shows the same line that is inserted into the field.
 */
final class Presets
{
    public const LIST = [
        'welcome_team',
        'welcome_settling',
        'welcome_lunch',
        'welcome_success',
    ];

    /**
     * @return list<array{code: string, label: string, text: string}>
     */
    public static function forClient(): array
    {
        $items = [];
        foreach (self::LIST as $code) {
            $text = (string) Loc::getMessage('BELVEB_WELCOME_PRESET_' . strtoupper($code));
            $items[] = [
                'code' => $code,
                'label' => $text,
                'text' => $text,
            ];
        }

        return $items;
    }
}
