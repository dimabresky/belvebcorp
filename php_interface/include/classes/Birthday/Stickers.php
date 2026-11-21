<?php

namespace Belveb\Birthday;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

/**
 * Sticker files live in the site template. Adding one is a file, a list row and a phrase.
 */
final class Stickers
{
    public const LIST = [
        'gift' => 'gift.webp',
        'cake' => 'cake.webp',
        'popper' => 'popper.webp',
        'heart' => 'heart.webp',
        'tulips' => 'tulips.webp',
        'party-hat' => 'party-hat.webp',
        'balloons' => 'balloons.webp',
        'teddy' => 'teddy.webp',
    ];

    /**
     * @return list<array{code: string, src: string, label: string}>
     */
    public static function forClient(): array
    {
        $items = [];
        foreach (self::LIST as $code => $file) {
            $items[] = [
                'code' => $code,
                'src' => self::src($code),
                'label' => (string) Loc::getMessage('BELVEB_BIRTHDAY_STICKER_' . strtoupper(str_replace('-', '_', $code))),
            ];
        }

        return $items;
    }

    public static function src(string $code): string
    {
        if (!isset(self::LIST[$code])) {
            return '';
        }
        $root = defined('SITE_TEMPLATE_PATH') ? SITE_TEMPLATE_PATH : '/local/templates/belvebcorp';

        return $root . '/images/birthday/stickers/' . self::LIST[$code];
    }
}
