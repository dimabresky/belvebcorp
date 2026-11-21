<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Fills charity collections from the active and closed screens. A second run skips existing XML_ID values.
 */
final class CharityCatalogSeeder
{
    private const INFO_URL = 'https://example.com';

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

        foreach ($this->collections() as $collection) {
            $elementId = $this->elementId($iblockId, $collection['xmlId']);
            if ($elementId > 0) {
                $this->fillActivity($elementId, $collection['start'], $collection['end']);
                $this->fillMaterials($iblockId, $elementId);
                $skipped++;
                continue;
            }

            $fields = [
                'IBLOCK_ID' => $iblockId,
                'NAME' => $collection['name'],
                'XML_ID' => $collection['xmlId'],
                'ACTIVE' => 'Y',
                'ACTIVE_FROM' => $collection['start'],
                'ACTIVE_TO' => $collection['end'],
                'SORT' => $collection['sort'],
                'PREVIEW_TEXT' => $collection['purpose'],
                'PREVIEW_TEXT_TYPE' => 'html',
                'DETAIL_TEXT_TYPE' => 'html',
                'PROPERTY_VALUES' => [
                    'STATUS' => $this->statusValue($iblockId, $collection['status']),
                    'INFO_LINK' => self::INFO_URL,
                    'APPEAL' => $this->sampleFile('appeal.pdf'),
                    'LEAFLET' => $this->sampleFile('leaflet.pdf'),
                ],
            ];

            $element = new \CIBlockElement();
            $id = $element->Add($fields);
            if (!$id) {
                throw new RuntimeException(
                    $this->phrase('BELVEB_CHARITY_SEED_NOT_ADDED') . ': ' . $collection['xmlId'] . '. ' . $element->LAST_ERROR
                );
            }
            $created++;
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'message' => $this->phrase('BELVEB_CHARITY_SEED_DONE'),
        ];
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => CharityIblockInstaller::TYPE_ID,
            'CODE' => CharityIblockInstaller::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException($this->phrase('BELVEB_CHARITY_SEED_NO_IBLOCK'));
        }

        return (int) $found['ID'];
    }

    private function statusValue(int $iblockId, string $xmlId): int
    {
        $enum = \CIBlockPropertyEnum::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'STATUS',
            'XML_ID' => $xmlId,
        ])->Fetch();
        if (!is_array($enum)) {
            throw new RuntimeException($this->phrase('BELVEB_CHARITY_SEED_NO_STATUS') . ': ' . $xmlId);
        }

        return (int) $enum['ID'];
    }

    private function elementId(int $iblockId, string $xmlId): int
    {
        $found = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'XML_ID' => $xmlId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();
        if (!is_array($found)) {
            return 0;
        }

        return (int) $found['ID'];
    }

    private function fillActivity(int $elementId, string $start, string $end): void
    {
        $row = \CIBlockElement::GetList([], [
            'ID' => $elementId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID', 'ACTIVE_FROM', 'ACTIVE_TO'])->Fetch();
        if (!is_array($row)) {
            return;
        }

        $fields = [];
        if ((string) $row['ACTIVE_FROM'] === '' && $start !== '') {
            $fields['ACTIVE_FROM'] = $start;
        }
        if ((string) $row['ACTIVE_TO'] === '' && $end !== '') {
            $fields['ACTIVE_TO'] = $end;
        }
        if ($fields === []) {
            return;
        }

        $element = new \CIBlockElement();
        if (!$element->Update($elementId, $fields)) {
            throw new RuntimeException($this->phrase('BELVEB_CHARITY_SEED_NOT_ADDED') . '. ' . $element->LAST_ERROR);
        }
    }

    private function fillMaterials(int $iblockId, int $elementId): void
    {
        $link = $this->propertyValue($iblockId, $elementId, 'INFO_LINK');
        $values = [];
        if ($link === '' || $link === '#') {
            $values['INFO_LINK'] = self::INFO_URL;
        }
        if ($this->propertyValue($iblockId, $elementId, 'APPEAL') === '') {
            $values['APPEAL'] = $this->sampleFile('appeal.pdf');
        }
        if ($this->propertyValue($iblockId, $elementId, 'LEAFLET') === '') {
            $values['LEAFLET'] = $this->sampleFile('leaflet.pdf');
        }
        if ($values === []) {
            return;
        }

        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, $values);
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
        if (preg_match('/^(appeal|leaflet)\.pdf$/', $name) !== 1) {
            throw new RuntimeException($this->phrase('BELVEB_CHARITY_SEED_NOT_ADDED'));
        }

        $path = dirname(__DIR__, 3) . '/tools/charity-samples/' . $name;
        $real = realpath($path);
        $root = realpath(dirname(__DIR__, 3) . '/tools/charity-samples');
        if ($real === false || $root === false || !is_file($real) || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException($this->phrase('BELVEB_CHARITY_SEED_NOT_ADDED') . ': ' . $name);
        }

        $file = \CFile::MakeFileArray($real);
        if (!is_array($file)) {
            throw new RuntimeException($this->phrase('BELVEB_CHARITY_SEED_NOT_ADDED') . ': ' . $name);
        }

        return $file;
    }

    /**
     * Texts are the Figma draft of screens 964:4944 and 980:7865.
     *
     * @return list<array{xmlId: string, sort: int, status: string, name: string, purpose: string, start: string, end: string}>
     */
    private function collections(): array
    {
        return [
            $this->card('charity-moseichuk', 100, 'active', 'Мосейчук Руслан Петрович, 2018 г.р.', 'Сбор на лечение (приобретение лекарственных средств).', '02.09.2026', '31.10.2026'),
            $this->card('charity-vasilev', 200, 'active', 'Васильев Даниил Андреевич, 1992 г.р.', 'Сбор на лечение и операцию.', '15.09.2026', '15.11.2026'),
            $this->card('charity-syurina', 300, 'active', 'Сюрина Лилия Андреевна, 2010 г.р.', 'Сбор на лечение и операцию.', '20.09.2026', '20.12.2026'),
            $this->card('charity-yashchenko', 400, 'active', 'Ященко Бронислава Брониславовна, 1978 г.р.', 'Сбор на приобретение протеза.', '25.09.2026', '25.11.2026'),
            $this->card('charity-lukovtsova', 500, 'closed', 'Луковцова Надежда Андреевна, 2023 г.р.', 'Сбор на реабилитацию.', '01.06.2026', '31.07.2026'),
            $this->card('charity-kulida', 600, 'closed', 'Кулида Максим Сергеевич, 2021 г.р.', 'Сбор на лечение (приобретение лекарственных средств).', '01.08.2026', '30.08.2026'),
            $this->card('charity-vinogradova', 700, 'closed', 'Виноградова Екатерина Вячеславовна, 2017 г.р.', 'Сбор на лечение (приобретение лекарственных средств).', '10.05.2026', '10.06.2026'),
        ];
    }

    /**
     * @return array{xmlId: string, sort: int, status: string, name: string, purpose: string, start: string, end: string}
     */
    private function card(
        string $xmlId,
        int $sort,
        string $status,
        string $name,
        string $purpose,
        string $start,
        string $end
    ): array {
        return [
            'xmlId' => $xmlId,
            'sort' => $sort,
            'status' => $status,
            'name' => $name,
            'purpose' => $purpose,
            'start' => $start,
            'end' => $end,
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
