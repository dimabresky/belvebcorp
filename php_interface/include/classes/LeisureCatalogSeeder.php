<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Fills leisure categories and events. A second run refreshes texts and fills pictures only when the element has none.
 */
final class LeisureCatalogSeeder
{
    public function __construct()
    {
        Loc::loadMessages(__DIR__ . '/LeisureIblockInstaller.php');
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
            'message' => $this->phrase('BELVEB_LEISURE_SEED_DONE'),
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
            'DATE_START' => $card['start'],
            'DATE_END' => $card['end'],
            'PLACE' => $card['place'],
            'PRICE' => $card['price'],
            'AGE' => $card['age'],
            'URL' => $card['url'],
        ];
        $preview = $this->picture((string) $card['preview']);
        $detail = $this->picture((string) $card['detailPicture']);
        $element = new \CIBlockElement();
        if ($elementId === 0) {
            $fields['IBLOCK_ID'] = $iblockId;
            $fields['XML_ID'] = $card['xmlId'];
            $fields['PROPERTY_VALUES'] = $properties;
            if ($preview !== null) {
                $fields['PREVIEW_PICTURE'] = $preview;
            }
            if ($detail !== null) {
                $fields['DETAIL_PICTURE'] = $detail;
            }
            if (!$element->Add($fields)) {
                throw new RuntimeException($this->phrase('BELVEB_LEISURE_SEED_NOT_SAVED') . ': ' . $card['xmlId'] . '. ' . $element->LAST_ERROR);
            }

            return;
        }

        $current = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'ID' => $elementId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID', 'PREVIEW_PICTURE', 'DETAIL_PICTURE'])->Fetch();
        if (is_array($current) && (int) $current['PREVIEW_PICTURE'] === 0 && $preview !== null) {
            $fields['PREVIEW_PICTURE'] = $preview;
        }
        if (is_array($current) && (int) $current['DETAIL_PICTURE'] === 0 && $detail !== null) {
            $fields['DETAIL_PICTURE'] = $detail;
        }
        if (!$element->Update($elementId, $fields)) {
            throw new RuntimeException($this->phrase('BELVEB_LEISURE_SEED_NOT_SAVED') . ': ' . $card['xmlId'] . '. ' . $element->LAST_ERROR);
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
        $path = dirname(__DIR__) . '/seed/leisure/' . $file;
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
            'XML_ID' => 'leisure-section-' . $section['code'],
        ]);
        if (!$id) {
            throw new RuntimeException($this->phrase('BELVEB_LEISURE_SEED_NOT_SAVED') . ': ' . $section['code'] . '. ' . $entity->LAST_ERROR);
        }

        return (int) $id;
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => LeisureIblockInstaller::TYPE_ID,
            'CODE' => LeisureIblockInstaller::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException($this->phrase('BELVEB_LEISURE_SEED_NO_IBLOCK'));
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

        return is_array($found) ? (int) $found['ID'] : 0;
    }

    /**
     * @return list<array{code: string, name: string, sort: int}>
     */
    private function sections(): array
    {
        return [
            ['code' => 'play', 'name' => 'Спектакль', 'sort' => 100],
            ['code' => 'tour', 'name' => 'Экскурсия', 'sort' => 200],
            ['code' => 'sport', 'name' => 'Спорт', 'sort' => 300],
            ['code' => 'study', 'name' => 'Обучение', 'sort' => 400],
            ['code' => 'show', 'name' => 'Выставка', 'sort' => 500],
        ];
    }

    /**
     * @return list<array<string, string|int>>
     */
    private function cards(): array
    {
        $link = 'https://example.com/leisure/';

        return [
            [
                'xmlId' => 'leisure-bernarda',
                'code' => 'dom-bernardy-alby',
                'section' => 'play',
                'sort' => 100,
                'activeFrom' => '01.11.2026',
                'name' => '«Дом Бернарды Альбы»',
                'start' => '29.09.2026 00:00:00',
                'end' => '13.11.2026 00:00:00',
                'place' => 'Новый театр, ул. Л. Чайкиной, 16',
                'price' => '39,50 - 55,00 BYN',
                'age' => '16+',
                'url' => $link . 'dom-bernardy-alby',
                'preview' => 'bernarda-preview.jpg',
                'detailPicture' => 'bernarda-detail.jpg',
                'detail' => "Федерико Гарсиа Лорка\nДрама из жизни женщин\n\nДалёкая, загадочная Испания. В дом Бернарды Альбы приходит горе: умирает муж и отец её детей. На руках у неё остаётся пять взрослых дочерей, и только старшая получает наследство, без которого у остальных нет шанса выйти замуж и обрести счастье.\n\nСтрасти кипят в этом закрытом доме. В округе нет достойных мужчин, и мать, бабушка, служанка и пять совершенно разных, жаждущих любви и счастья девушек начинают жалить друг друга, не находя выхода своим инстинктам и желаниям.",
            ],
            [
                'xmlId' => 'leisure-slodych',
                'code' => 'slodych',
                'section' => 'tour',
                'sort' => 200,
                'activeFrom' => '28.10.2026',
                'name' => 'Экскурсия на фабрику «Слодыч»',
                'start' => '30.09.2026 11:00:00',
                'end' => '',
                'place' => 'ул. Радиальная, 54',
                'price' => '25,00 BYN',
                'age' => '',
                'url' => $link . 'slodych',
                'preview' => 'slodych.jpg',
                'detailPicture' => 'slodych.jpg',
                'detail' => "Экскурсия по производству кондитерской фабрики «Слодыч».\n\nГости увидят, как появляются конфеты и шоколад, и смогут задать вопросы технологам.",
            ],
            [
                'xmlId' => 'leisure-dynamo',
                'code' => 'dinamo-torpedo',
                'section' => 'sport',
                'sort' => 300,
                'activeFrom' => '20.10.2026',
                'name' => 'Динамо-Минск vs Торпедо',
                'start' => '30.09.2026 11:00:00',
                'end' => '',
                'place' => 'Минск-Арена, пр-т Победителей, 111',
                'price' => '15,00 - 40,00 BYN',
                'age' => '',
                'url' => $link . 'dinamo-torpedo',
                'preview' => 'sport.jpg',
                'detailPicture' => 'sport.jpg',
                'detail' => "Домашний матч «Динамо-Минск».\n\nСбор гостей за час до начала. Билеты распределяются по заявкам подразделений.",
            ],
            [
                'xmlId' => 'leisure-love',
                'code' => 'ozhivlyaya-lyubov',
                'section' => 'play',
                'sort' => 400,
                'activeFrom' => '15.10.2026',
                'name' => '«Оживляя любовь»',
                'start' => '30.09.2026 11:00:00',
                'end' => '',
                'place' => 'Индустриальный парк Великий Камень, Пекинский пр-т, 29',
                'price' => '20,00 BYN',
                'age' => '12+',
                'url' => $link . 'ozhivlyaya-lyubov',
                'preview' => 'love.jpg',
                'detailPicture' => 'love.jpg',
                'detail' => "Спектакль «Оживляя любовь».\n\nВыезд от главного офиса организованной группой.",
            ],
            [
                'xmlId' => 'leisure-swan',
                'code' => 'lebedinoe-ozero',
                'section' => 'play',
                'sort' => 500,
                'activeFrom' => '10.10.2026',
                'name' => '«Лебединое озеро»',
                'start' => '29.10.2026 00:00:00',
                'end' => '17.11.2026 00:00:00',
                'place' => 'ул. Мясникова, 14',
                'price' => '30,00 - 70,00 BYN',
                'age' => '6+',
                'url' => $link . 'lebedinoe-ozero',
                'preview' => 'swan.jpg',
                'detailPicture' => 'swan.jpg',
                'detail' => "Балет «Лебединое озеро».\n\nПоказ идёт несколько вечеров. Дата в билете уточняется при записи.",
            ],
            [
                'xmlId' => 'leisure-dom27',
                'code' => 'dom-27',
                'section' => 'study',
                'sort' => 600,
                'activeFrom' => '08.10.2026',
                'name' => 'ДОМ 27',
                'start' => '08.10.2026 19:00:00',
                'end' => '',
                'place' => 'ул. Тимирязева, 76а',
                'price' => '',
                'age' => '16+',
                'url' => $link . 'dom-27',
                'preview' => 'dom27.jpg',
                'detailPicture' => 'dom27.jpg',
                'detail' => "Встреча в пространстве ДОМ 27.\n\nКороткий разговор о городских проектах и запись на следующие занятия.",
            ],
            [
                'xmlId' => 'leisure-salon',
                'code' => 'osenniy-salon',
                'section' => 'show',
                'sort' => 700,
                'activeFrom' => '05.10.2026',
                'name' => 'Осенний салон с Белгазпромбанком',
                'start' => '05.09.2026 00:00:00',
                'end' => '19.10.2026 00:00:00',
                'place' => 'ул. Козлова, 3',
                'price' => '',
                'age' => '',
                'url' => $link . 'osenniy-salon',
                'preview' => 'salon.jpg',
                'detailPicture' => 'salon.jpg',
                'detail' => "Выставка «Осенний салон».\n\nВход свободный в часы работы площадки.",
            ],
            [
                'xmlId' => 'leisure-film',
                'code' => 'belarusfilm',
                'section' => 'tour',
                'sort' => 800,
                'activeFrom' => '01.10.2026',
                'name' => 'Обзорная экскурсия в «Беларусьфильм»',
                'start' => '10.09.2026 00:00:00',
                'end' => '20.11.2026 00:00:00',
                'place' => 'пр-т Независимости, 98',
                'price' => '10,00 BYN',
                'age' => '',
                'url' => '',
                'preview' => 'film.jpg',
                'detailPicture' => 'film.jpg',
                'detail' => "Обзорная экскурсия по киностудии «Беларусьфильм».\n\nГруппа собирается у проходной. Запись закрывается за два дня.",
            ],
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
