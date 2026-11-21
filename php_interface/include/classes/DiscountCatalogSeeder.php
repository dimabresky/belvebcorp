<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Fills discount categories and offers. A second run refreshes texts and fills pictures only when the element has none.
 */
final class DiscountCatalogSeeder
{
    public function __construct()
    {
        Loc::loadMessages(__DIR__ . '/DiscountIblockInstaller.php');
    }

    /**
     * @return array{created: int, updated: int, message: string}
     */
    public function seed(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $iblockId = $this->iblockId();
        $sections = [];
        foreach ($this->sections() as $section) {
            $sections[$section['code']] = $this->sectionId($iblockId, $section);
        }

        $created = 0;
        $updated = 0;
        foreach ($this->cards() as $card) {
            $elementId = $this->elementId($iblockId, $card['xmlId']);
            $this->save($iblockId, $elementId, $sections[$card['section']], $card);
            if ($elementId > 0) {
                $updated++;
            } else {
                $created++;
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'message' => $this->phrase('BELVEB_DISCOUNT_SEED_DONE'),
        ];
    }

    /**
     * @param array<string, string|int> $card
     */
    private function save(int $iblockId, int $elementId, int $sectionId, array $card): void
    {
        $fields = [
            'NAME' => $card['name'],
            'CODE' => $card['code'],
            'ACTIVE' => 'Y',
            'SORT' => $card['sort'],
            'IBLOCK_SECTION_ID' => $sectionId,
            'ACTIVE_FROM' => $card['activeFrom'],
            'DETAIL_TEXT' => $card['detail'],
            'PREVIEW_TEXT_TYPE' => 'html',
            'DETAIL_TEXT_TYPE' => 'html',
        ];
        $properties = [
            'DISCOUNT' => $card['discount'],
            'ORGANIZATION' => $card['organization'],
            'VALID_TO' => $card['validTo'],
            'ADDRESS' => $card['address'],
            'PROMO' => (string) $card['code'],
        ];
        $logo = $this->picture((string) $card['logo']);
        $photo = $this->picture((string) $card['photo']);
        $element = new \CIBlockElement();
        if ($elementId === 0) {
            $fields['IBLOCK_ID'] = $iblockId;
            $fields['XML_ID'] = $card['xmlId'];
            $fields['PROPERTY_VALUES'] = $properties;
            if ($logo !== null) {
                $fields['PREVIEW_PICTURE'] = $logo;
            }
            if ($photo !== null) {
                $fields['DETAIL_PICTURE'] = $photo;
            }
            if (!$element->Add($fields)) {
                throw new RuntimeException($this->phrase('BELVEB_DISCOUNT_SEED_NOT_SAVED') . ': ' . $card['xmlId'] . '. ' . $element->LAST_ERROR);
            }

            return;
        }

        $current = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'ID' => $elementId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID', 'PREVIEW_PICTURE', 'DETAIL_PICTURE'])->Fetch();
        if (is_array($current) && (int) $current['PREVIEW_PICTURE'] === 0 && $logo !== null) {
            $fields['PREVIEW_PICTURE'] = $logo;
        }
        if (is_array($current) && (int) $current['DETAIL_PICTURE'] === 0 && $photo !== null) {
            $fields['DETAIL_PICTURE'] = $photo;
        }
        if (!$element->Update($elementId, $fields)) {
            throw new RuntimeException($this->phrase('BELVEB_DISCOUNT_SEED_NOT_SAVED') . ': ' . $card['xmlId'] . '. ' . $element->LAST_ERROR);
        }
        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, $properties);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function picture(string $file): ?array
    {
        if ($file === '') {
            return null;
        }
        $path = dirname(__DIR__) . '/seed/discounts/' . $file;
        if (!is_file($path)) {
            return null;
        }
        $prepared = \CFile::MakeFileArray($path);
        if (!is_array($prepared)) {
            return null;
        }

        return $prepared;
    }

    /**
     * @param array{code: string, name: string, sort: int} $section
     */
    private function sectionId(int $iblockId, array $section): int
    {
        $found = \CIBlockSection::GetList([], [
            'IBLOCK_ID' => $iblockId,
            '=CODE' => $section['code'],
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['ID'])->Fetch();
        if (is_array($found)) {
            return (int) $found['ID'];
        }

        $entity = new \CIBlockSection();
        $id = $entity->Add([
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'NAME' => $section['name'],
            'CODE' => $section['code'],
            'SORT' => $section['sort'],
            'XML_ID' => 'discount-section-' . $section['code'],
        ]);
        if (!$id) {
            throw new RuntimeException($this->phrase('BELVEB_DISCOUNT_SEED_NOT_SAVED') . ': ' . $section['code'] . '. ' . $entity->LAST_ERROR);
        }

        return (int) $id;
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => DiscountIblockInstaller::TYPE_ID,
            'CODE' => DiscountIblockInstaller::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException($this->phrase('BELVEB_DISCOUNT_SEED_NO_IBLOCK'));
        }

        return (int) $found['ID'];
    }

    private function elementId(int $iblockId, string $xmlId): int
    {
        $found = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            '=XML_ID' => $xmlId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();
        if (!is_array($found)) {
            return 0;
        }

        return (int) $found['ID'];
    }

    /**
     * @return list<array{code: string, name: string, sort: int}>
     */
    private function sections(): array
    {
        return [
            ['code' => 'fitness', 'name' => 'Фитнес и СПА', 'sort' => 100],
            ['code' => 'food', 'name' => 'Рестораны и кафе', 'sort' => 200],
            ['code' => 'fun', 'name' => 'Развлечения', 'sort' => 300],
        ];
    }

    /**
     * @return list<array<string, string|int>>
     */
    private function cards(): array
    {
        $empty = [
            'discount' => '',
            'organization' => '',
            'validTo' => '',
            'address' => '',
            'promo' => '',
            'detail' => '',
            'logo' => '',
            'photo' => '',
        ];

        return [
            array_merge($empty, [
                'xmlId' => 'discount-adrenaline',
                'code' => 'adrenaline',
                'section' => 'fitness',
                'sort' => 100,
                'activeFrom' => '01.11.2026 10:00:00',
                'name' => 'Безлимит «Все включено» со скидкой до 50% в «Адреналин» на Кабушкина',
                'discount' => 'до 50%',
                'organization' => 'Адреналин',
                'validTo' => 'до 08 октября',
                'address' => 'г. Минск, ул. Кабушкина',
                'logo' => 'adrenaline-logo.png',
                'photo' => 'adrenaline-photo.jpg',
                'detail' => "Условия\nБезлимит «Все включено» в клубе «Адреналин». Скидка действует до указанной даты и не суммируется с другими акциями клуба.",
            ]),
            array_merge($empty, [
                'xmlId' => 'discount-nova',
                'code' => 'nova-shangrila',
                'section' => 'fitness',
                'sort' => 200,
                'activeFrom' => '28.10.2026 10:00:00',
                'name' => 'SPA, аквазона и термальная зона от 39 р. в «Nova Shangrila SPA&Fitness»',
                'discount' => 'от 39 р.',
                'organization' => 'Nova Shangrila',
                'validTo' => 'до 08 октября',
                'logo' => 'nova-logo.png',
                'photo' => 'nova-photo.jpg',
                'detail' => "Условия\nПосещение SPA, аквазоны и термальной зоны по специальной цене. Подробности уточняйте на ресепшен.",
            ]),
            array_merge($empty, [
                'xmlId' => 'discount-art-kebab',
                'code' => 'art-kebab',
                'section' => 'food',
                'sort' => 300,
                'activeFrom' => '20.10.2026 10:00:00',
                'name' => 'Фэст Art Kebab! 24 вида шаурмы от 7 р. + скидка до 40% на все меню с доставкой!',
                'discount' => 'до 40%',
                'organization' => 'Art Kebab',
                'validTo' => 'до 08 октября',
                'logo' => 'art-kebab-logo.png',
                'photo' => 'art-kebab-photo.jpg',
                'detail' => "Условия\nСкидка до 40% на меню с доставкой. Акция не суммируется с другими предложениями заведения.",
            ]),
            array_merge($empty, [
                'xmlId' => 'discount-pad-thai',
                'code' => 'pad-thai',
                'section' => 'food',
                'sort' => 400,
                'activeFrom' => '15.10.2026 10:00:00',
                'name' => 'Комбо из паназиатских блюд от 38 р. в «Pad Thai»',
                'discount' => 'от 38 р.',
                'organization' => 'Pad Thai',
                'validTo' => 'до 28 октября',
                'logo' => 'pad-thai-logo.png',
                'photo' => 'pad-thai-photo.jpg',
                'detail' => "Условия\nКомбо из паназиатских блюд по специальной цене. Предложение действует в зале ресторана.",
            ]),
            array_merge($empty, [
                'xmlId' => 'discount-tokyo-sushi',
                'code' => 'tokyo-sushi',
                'section' => 'food',
                'sort' => 500,
                'activeFrom' => '10.10.2026 10:00:00',
                'name' => 'Фэст! Большие роллы! Топ состав! Суши-сеты от 28 р./кг в «TOKYO SUSHI»',
                'discount' => 'от 28 р./кг',
                'organization' => 'TOKYO SUSHI',
                'validTo' => 'до 30 октября',
                'section' => 'food',
                'logo' => 'tokyo-logo.png',
                'photo' => 'tokyo-photo.jpg',
                'detail' => "Условия\nСуши-сеты по специальной цене за килограмм. Состав и наличие уточняйте в ресторане.",
            ]),
            array_merge($empty, [
                'xmlId' => 'discount-freestyle',
                'code' => 'freestyle',
                'section' => 'fun',
                'sort' => 600,
                'activeFrom' => '01.10.2026 10:00:00',
                'name' => 'Аквапарк «Фристайл» от 11 р./час, с банями от 15 р./час + акция на VIP-зону в Минске',
                'discount' => 'до -27%',
                'organization' => 'Фристайл',
                'validTo' => 'до 01.11.2026 г.',
                'address' => 'г. Минск , ул. Сурганова, д. 4А',
                'logo' => 'freestyle-logo.png',
                'photo' => 'freestyle-photo.jpg',
                'detail' => "Условия\nПолучить промокод можно до 01.11, воспользоваться до 29.11.26.\n\n- Билеты приобретаются в кассе аквапарка с предоставлением Qr-кода на скидку.\n- Предварительная запись на VIP-зону обязательна.\n- Qr-код дает право на скидку до 27% на билеты в аквапарк «Фристайл».\n- Один Qr-код — один билет для одного человека со скидкой.\n\nОсобенности\n- Скидка предоставляется только при наличии промокода.\n- Скидка не суммируется с другими скидками аквапарка «Фристайл».\n- Акция не распространяется на покупку подарочных сертификатов.",
            ]),
        ];
    }

    private function phrase(string $code): string
    {
        $message = Loc::getMessage($code);
        if (!is_string($message) || $message === '') {
            throw new RuntimeException('Missing phrase ' . $code);
        }

        return $message;
    }
}
