<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Fills EDI topics from the information-day screen. A second run skips an existing XML_ID.
 */
final class EdiCatalogSeeder
{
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

        foreach ($this->topics() as $topic) {
            $elementId = $this->elementId($iblockId, $topic['xmlId']);
            if ($elementId > 0) {
                $this->fillDocuments($iblockId, $elementId, $topic['files']);
                $skipped++;
                continue;
            }

            $element = new \CIBlockElement();
            $id = $element->Add([
                'IBLOCK_ID' => $iblockId,
                'NAME' => $topic['name'],
                'XML_ID' => $topic['xmlId'],
                'ACTIVE' => 'Y',
                'SORT' => $topic['sort'],
                'PROPERTY_VALUES' => [
                    'DOCUMENTS' => $this->documents($topic['files']),
                ],
            ]);
            if (!$id) {
                throw new RuntimeException(
                    $this->phrase('BELVEB_EDI_SEED_NOT_ADDED') . ': ' . $topic['xmlId'] . '. ' . $element->LAST_ERROR
                );
            }
            $created++;
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'message' => $this->phrase('BELVEB_EDI_SEED_DONE'),
        ];
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => EdiIblockInstaller::TYPE_ID,
            'CODE' => EdiIblockInstaller::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException($this->phrase('BELVEB_EDI_SEED_NO_IBLOCK'));
        }

        return (int) $found['ID'];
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

    /**
     * Keeps files already attached and adds only the missing slots.
     * Passing new files alone would replace the whole property.
     *
     * @param list<array{ext: string, description: string}> $files
     */
    private function fillDocuments(int $iblockId, int $elementId, array $files): void
    {
        $kept = [];
        $rows = \CIBlockElement::GetProperty($iblockId, $elementId, ['SORT' => 'ASC', 'ID' => 'ASC'], ['CODE' => 'DOCUMENTS']);
        while ($row = $rows->Fetch()) {
            $valueId = (int) ($row['PROPERTY_VALUE_ID'] ?? 0);
            if ($valueId <= 0 || (int) ($row['VALUE'] ?? 0) <= 0) {
                continue;
            }
            $kept[$valueId] = [
                'VALUE' => [
                    'name' => '',
                    'type' => '',
                    'tmp_name' => '',
                    'error' => 4,
                    'size' => 0,
                ],
                'DESCRIPTION' => (string) ($row['DESCRIPTION'] ?? ''),
            ];
        }
        if (count($kept) >= count($files)) {
            return;
        }

        $values = $kept;
        foreach ($this->documents(array_slice($files, count($kept))) as $index => $file) {
            $values['n' . $index] = $file;
        }

        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, [
            'DOCUMENTS' => $values,
        ]);
    }

    /**
     * @param list<array{ext: string, description: string}> $files
     * @return list<array{VALUE: array<string, mixed>, DESCRIPTION: string}>
     */
    private function documents(array $files): array
    {
        $values = [];
        foreach ($files as $file) {
            $values[] = $this->sample($file['ext'], $file['description']);
        }

        return $values;
    }

    /**
     * @return array{VALUE: array<string, mixed>, DESCRIPTION: string}
     */
    private function sample(string $extension, string $description): array
    {
        if ($extension !== 'doc' && $extension !== 'pptx') {
            throw new RuntimeException($this->phrase('BELVEB_EDI_SEED_NOT_ADDED'));
        }

        $path = dirname(__DIR__, 3) . '/tools/edi-samples/material.' . $extension;
        $real = realpath($path);
        $root = realpath(dirname(__DIR__, 3) . '/tools/edi-samples');
        if ($real === false || $root === false || !is_file($real) || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException($this->phrase('BELVEB_EDI_SEED_NOT_ADDED') . ': ' . $extension);
        }

        $file = \CFile::MakeFileArray($real);
        if (!is_array($file)) {
            throw new RuntimeException($this->phrase('BELVEB_EDI_SEED_NOT_ADDED') . ': ' . $extension);
        }
        $file['name'] = 'material.' . $extension;
        $file['MODULE_ID'] = 'iblock';

        return [
            'VALUE' => $file,
            'DESCRIPTION' => $description,
        ];
    }

    /**
     * Names and counts follow the information-day cards. Only the first topic has the five captions from the materials panel.
     *
     * @return list<array{xmlId: string, sort: int, name: string, files: list<array{ext: string, description: string}>}>
     */
    private function topics(): array
    {
        $named = [
            ['ext' => 'doc', 'description' => 'Общий материал'],
            ['ext' => 'pptx', 'description' => 'Перезентация'],
            ['ext' => 'doc', 'description' => 'Материал, адресованный работникам предприятий реального сектора экономики'],
            ['ext' => 'doc', 'description' => 'Материал, адресованный молодежи'],
            ['ext' => 'doc', 'description' => 'Материал, адресованный представителям интеллигенции'],
        ];

        return [
            $this->topic('edi-elections', 100, 'Выборы Президента Республики Беларусь: будущее зависит от нас', $named),
            $this->topic('edi-family', 200, 'Семейное воспитание как основа сильного государства', $this->copies(5)),
            $this->topic('edi-together', 300, 'Мы вместе навсегда: к 85-летию воссоединения Западной Беларуси и БССР', $this->copies(5)),
            $this->topic('edi-portal', 400, 'Единый портал электронных услуг и приложение «Е-паслуга» (дополнительная тема)', $this->copies(1)),
            $this->topic('edi-hygiene', 500, 'Информационная гигиена или как не стать жертвой дезинформации (основная тема)', $this->copies(2)),
            $this->topic('edi-leader', 600, 'Сильный лидер – гарант стабильности и безопасности государства: к 30-летию института президентства в Республике Беларусь', $this->copies(4)),
            $this->topic('edi-bagration', 700, 'Беларусь – от освобождения к независимости (к 80-летию освобождения Беларуси от немецко-фашистских захватчиков. Операция «Багратион»). Политика корректировки исторической памяти о войне', $this->copies(1)),
            $this->topic('edi-bagration-short', 800, 'Беларусь – от освобождения к независимости (к 80-летию освобождения Беларуси от немецко-фашистских захватчиков. Операция «Багратион»)', $this->copies(1)),
            $this->topic('edi-message', 900, 'Ключевые аспекты послания президента Республики Беларусь А.Г.Лукашенко белорусскому народу и Национальному Собранию Республики Беларусь', $this->copies(1)),
            $this->topic('edi-assembly', 1000, 'Всебелорусское народное собрание – гарант политической стабильности и суверенитета', $this->copies(2)),
        ];
    }

    /**
     * @param list<array{ext: string, description: string}> $files
     * @return array{xmlId: string, sort: int, name: string, files: list<array{ext: string, description: string}>}
     */
    private function topic(string $xmlId, int $sort, string $name, array $files): array
    {
        return [
            'xmlId' => $xmlId,
            'sort' => $sort,
            'name' => $name,
            'files' => $files,
        ];
    }

    /**
     * @return list<array{ext: string, description: string}>
     */
    private function copies(int $count): array
    {
        $files = [];
        for ($index = 0; $index < $count; $index++) {
            $files[] = ['ext' => 'doc', 'description' => 'Материал'];
        }

        return $files;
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
