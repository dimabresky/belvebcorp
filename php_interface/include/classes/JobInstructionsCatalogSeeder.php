<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Adds the job instruction from the intranet popup. A second run leaves the element alone,
 * including a file attached by hand.
 */
final class JobInstructionsCatalogSeeder
{
    private const XML_ID = 'di-fd-047';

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
        if ($this->elementId($iblockId) > 0) {
            return [
                'created' => 0,
                'skipped' => 1,
                'message' => $this->phrase('BELVEB_JOB_INSTRUCTIONS_SEED_DONE'),
            ];
        }

        $element = new \CIBlockElement();
        $id = $element->Add([
            'IBLOCK_ID' => $iblockId,
            'NAME' => 'Должностная инструкция ДИ-ФД-047',
            'XML_ID' => self::XML_ID,
            'ACTIVE' => 'Y',
            'SORT' => 100,
            'PREVIEW_TEXT' => 'Руководит отделом аналитики Финансового департамента: организует подготовку управленческой и регуляторной отчётности, финансовое планирование и контроль качества данных. Подчиняется директору финансового департамента.',
            'PREVIEW_TEXT_TYPE' => 'html',
            'DETAIL_TEXT_TYPE' => 'html',
            'PROPERTY_VALUES' => [
                JobInstructionsIblockInstaller::VERSION_CODE => '3.2',
                JobInstructionsIblockInstaller::APPROVED_DATE_CODE => '02.03.2026',
                JobInstructionsIblockInstaller::APPROVED_BY_CODE => 'Д. О. Савицкий',
                JobInstructionsIblockInstaller::ACKNOWLEDGED_DATE_CODE => '05.03.2026',
            ],
        ]);
        if (!$id) {
            throw new RuntimeException(
                $this->phrase('BELVEB_JOB_INSTRUCTIONS_SEED_NOT_ADDED') . ': ' . self::XML_ID . '. ' . $element->LAST_ERROR
            );
        }

        return [
            'created' => 1,
            'skipped' => 0,
            'message' => $this->phrase('BELVEB_JOB_INSTRUCTIONS_SEED_DONE'),
        ];
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => JobInstructionsIblockInstaller::TYPE_ID,
            'CODE' => JobInstructionsIblockInstaller::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException($this->phrase('BELVEB_JOB_INSTRUCTIONS_SEED_NO_IBLOCK'));
        }

        return (int) $found['ID'];
    }

    private function elementId(int $iblockId): int
    {
        $found = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'XML_ID' => self::XML_ID,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();
        if (!is_array($found)) {
            return 0;
        }

        return (int) $found['ID'];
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
