<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Fills associations from screen 985:8662. A second run skips existing XML_ID values.
 */
final class AssociationsCatalogSeeder
{
    private const JOIN_TEXT = 'Напишите председателю — он пришлёт заявление и расскажет о следующих шагах.';

    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * @return array{created: int, skipped: int, message: string}
     */
    public function seed(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $iblockId = $this->iblockId();
        $created = 0;
        $skipped = 0;

        foreach ($this->cards() as $card) {
            $elementId = $this->elementId($iblockId, $card['xmlId']);
            if ($elementId > 0) {
                $this->fillIcon($iblockId, $elementId, $card['icon']);
                $skipped++;
                continue;
            }

            $fields = [
                'IBLOCK_ID' => $iblockId,
                'NAME' => $card['name'],
                'CODE' => $card['code'],
                'XML_ID' => $card['xmlId'],
                'ACTIVE' => 'Y',
                'SORT' => $card['sort'],
                'PREVIEW_TEXT' => $card['preview'],
                'PREVIEW_TEXT_TYPE' => 'text',
                'PROPERTY_VALUES' => [
                    'SHORT_NAME' => $card['shortName'],
                    'BADGE_BG' => $card['badgeBg'],
                    'CHAIR_NAME' => $card['chairName'],
                    'CHAIR_POSITION' => $card['chairPosition'],
                    'CHAIR_PHONE' => $card['chairPhone'],
                    'JOIN_TEXT' => self::JOIN_TEXT,
                    'APPLY_EMAIL' => $card['email'],
                    'ICON' => $this->sampleFile($card['icon']),
                ],
            ];

            $element = new \CIBlockElement();
            $id = $element->Add($fields);
            if (!$id) {
                throw new RuntimeException(
                    $this->phrase('BELVEB_ASSOCIATIONS_SEED_NOT_ADDED') . ': ' . $card['xmlId'] . '. ' . $element->LAST_ERROR
                );
            }
            $created++;
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'message' => $this->phrase('BELVEB_ASSOCIATIONS_SEED_DONE'),
        ];
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => AssociationsIblockInstaller::TYPE_ID,
            'CODE' => AssociationsIblockInstaller::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException($this->phrase('BELVEB_ASSOCIATIONS_SEED_NO_IBLOCK'));
        }

        return (int) $found['ID'];
    }

    private function elementId(int $iblockId, string $xmlId): int
    {
        $found = \CIBlockElement::GetList(
            [],
            [
                'IBLOCK_ID' => $iblockId,
                '=XML_ID' => $xmlId,
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            ['nTopCount' => 1],
            ['ID']
        )->Fetch();
        if (!is_array($found)) {
            return 0;
        }

        return (int) $found['ID'];
    }

    private function fillIcon(int $iblockId, int $elementId, string $name): void
    {
        if ($this->propertyValue($iblockId, $elementId, 'ICON') !== '') {
            return;
        }

        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, [
            'ICON' => $this->sampleFile($name),
        ]);
    }

    private function propertyValue(int $iblockId, int $elementId, string $code): string
    {
        $row = \CIBlockElement::GetProperty($iblockId, $elementId, [], ['CODE' => $code])->Fetch();
        if (!is_array($row)) {
            return '';
        }

        return trim((string) ($row['VALUE'] ?? ''));
    }

    /**
     * @return array<string, mixed>
     */
    private function sampleFile(string $name): array
    {
        if (preg_match('/^(profsoyuz\.svg|brsm\.png|belaya-rus\.png|bszh\.png|boov\.png)$/', $name) !== 1) {
            throw new RuntimeException($this->phrase('BELVEB_ASSOCIATIONS_SEED_NOT_ADDED'));
        }

        $root = realpath(dirname(__DIR__, 3) . '/templates/belvebcorp/images/associations');
        $real = $root === false ? false : realpath($root . DIRECTORY_SEPARATOR . $name);
        if ($real === false || $root === false || !is_file($real) || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException($this->phrase('BELVEB_ASSOCIATIONS_SEED_NOT_ADDED') . ': ' . $name);
        }

        $file = \CFile::MakeFileArray($real);
        if (!is_array($file)) {
            throw new RuntimeException($this->phrase('BELVEB_ASSOCIATIONS_SEED_NOT_ADDED') . ': ' . $name);
        }

        return $file;
    }

    /**
     * Texts and colors are the draft of screen 985:8662.
     *
     * @return list<array{xmlId: string, code: string, sort: int, name: string, preview: string, shortName: string, badgeBg: string, chairName: string, chairPosition: string, chairPhone: string, email: string, icon: string}>
     */
    private function cards(): array
    {
        return [
            [
                'xmlId' => 'association-profsoyuz',
                'code' => 'profsoyuz',
                'sort' => 100,
                'name' => 'Первичная профсоюзная организация ОАО «Банк БелВЭБ»',
                'preview' => 'Защищает трудовые и социально-экономические права сотрудников, участвует в заключении коллективного договора, организует оздоровление, материальную помощь и праздники для работников и их детей.',
                'shortName' => 'Профсоюз',
                'badgeBg' => '#EEF2FF',
                'chairName' => 'Ольга Викторовна Петрович',
                'chairPosition' => 'Председатель профкома',
                'chairPhone' => '+375 (17) 555-15-02',
                'email' => 'o.petrovich@example.by',
                'icon' => 'profsoyuz.svg',
            ],
            [
                'xmlId' => 'association-brsm',
                'code' => 'brsm',
                'sort' => 200,
                'name' => 'Первичная организация ОО «Белорусский республиканский союз молодёжи»',
                'preview' => 'Объединяет молодых сотрудников банка до 31 года. Волонтёрские акции, спортивные и интеллектуальные турниры, обучающие программы и помощь в адаптации новичков.',
                'shortName' => 'БРСМ',
                'badgeBg' => '#FFF1F2',
                'chairName' => 'Артём Сергеевич Лукашевич',
                'chairPosition' => 'Секретарь ПО ОО «БРСМ»',
                'chairPhone' => '+375 (17) 445-15-11',
                'email' => 'a.lukashevich@example.by',
                'icon' => 'brsm.png',
            ],
            [
                'xmlId' => 'association-belaya-rus',
                'code' => 'belaya-rus',
                'sort' => 300,
                'name' => 'Первичная организация РОО «Белая Русь»',
                'preview' => 'Участвует в общественно-политической жизни, поддерживает патриотические, культурные и социальные инициативы, проводит встречи и благотворительные акции.',
                'shortName' => 'Белая Русь',
                'badgeBg' => '#ECFDF5',
                'chairName' => 'Игорь Николаевич Шевчук',
                'chairPosition' => 'Председатель первичной организации',
                'chairPhone' => '+375 (17) 555-15-02',
                'email' => 'i.shevchuk@example.by',
                'icon' => 'belaya-rus.png',
            ],
            [
                'xmlId' => 'association-bszh',
                'code' => 'bszh',
                'sort' => 400,
                'name' => 'Первичная организация ОО «Белорусский союз женщин»',
                'preview' => 'Поддерживает женщин-сотрудниц и их семьи: мероприятия к праздникам, помощь многодетным семьям, социальные проекты и программы профессионального развития.',
                'shortName' => 'БСЖ',
                'badgeBg' => '#FFFBEB',
                'chairName' => 'Наталья Александровна Гриб',
                'chairPosition' => 'Председатель первичной организации',
                'chairPhone' => '+375 (17) 345-65-23',
                'email' => 'n.grib@example.by',
                'icon' => 'bszh.png',
            ],
            [
                'xmlId' => 'association-boov',
                'code' => 'boov',
                'sort' => 500,
                'name' => 'Первичная организация ОО «Белорусское общество охотников и рыболовов»',
                'preview' => 'Объединяет любителей охоты и рыбалки: совместные выезды, соревнования, помощь в оформлении документов и путёвок.',
                'shortName' => 'БООВ',
                'badgeBg' => '#F0F9FF',
                'chairName' => 'Виктор Павлович Жук',
                'chairPosition' => 'Председатель первичной организации',
                'chairPhone' => '+375 (17) 333-12-56',
                'email' => 'v.zhuk@example.by',
                'icon' => 'boov.png',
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
