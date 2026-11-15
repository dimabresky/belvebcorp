<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the job-instructions iblock in the portal resources type.
 * A second run adds only missing properties.
 */
final class JobInstructionsIblockInstaller
{
    public const TYPE_ID = 'belveb_resources';

    public const IBLOCK_CODE = 'job_instructions';

    public const VERSION_CODE = 'VERSION';

    public const APPROVED_DATE_CODE = 'APPROVED_DATE';

    public const APPROVED_BY_CODE = 'APPROVED_BY';

    public const ACKNOWLEDGED_DATE_CODE = 'ACKNOWLEDGED_DATE';

    public const FILE_CODE = 'FILE';

    private const API_CODE = 'JobInstructions';

    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * @return array{id: int, created: bool, message: string}
     */
    public function install(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $this->installType();
        $found = $this->findIblock();
        $created = false;
        if ($found === null) {
            $id = $this->createIblock();
            $created = true;
        } else {
            $id = $found;
        }

        $this->ensureProperty($id, [
            'NAME' => $this->phrase('BELVEB_JOB_INSTRUCTIONS_PROP_VERSION'),
            'CODE' => self::VERSION_CODE,
            'PROPERTY_TYPE' => 'N',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => 100,
        ]);
        $this->ensureProperty($id, $this->dateProperty(
            self::APPROVED_DATE_CODE,
            'BELVEB_JOB_INSTRUCTIONS_PROP_APPROVED_DATE',
            200
        ));
        $this->ensureProperty($id, [
            'NAME' => $this->phrase('BELVEB_JOB_INSTRUCTIONS_PROP_APPROVED_BY'),
            'CODE' => self::APPROVED_BY_CODE,
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => 300,
        ]);
        $this->ensureProperty($id, $this->dateProperty(
            self::ACKNOWLEDGED_DATE_CODE,
            'BELVEB_JOB_INSTRUCTIONS_PROP_ACKNOWLEDGED_DATE',
            400
        ));
        $this->ensureProperty($id, [
            'NAME' => $this->phrase('BELVEB_JOB_INSTRUCTIONS_PROP_FILE'),
            'CODE' => self::FILE_CODE,
            'PROPERTY_TYPE' => 'F',
            'FILE_TYPE' => 'pdf',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => 500,
        ]);
        $this->ensureHtmlDetail($id);

        return [
            'id' => $id,
            'created' => $created,
            'message' => $this->phrase($created ? 'BELVEB_JOB_INSTRUCTIONS_CREATED' : 'BELVEB_JOB_INSTRUCTIONS_EXISTS'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dateProperty(string $code, string $namePhrase, int $sort): array
    {
        return [
            'NAME' => $this->phrase($namePhrase),
            'CODE' => $code,
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'Date',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => $sort,
        ];
    }

    private function installType(): void
    {
        $found = \CIBlockType::GetByID(self::TYPE_ID)->Fetch();
        if (is_array($found)) {
            return;
        }

        $type = new \CIBlockType();
        $added = $type->Add([
            'ID' => self::TYPE_ID,
            'SECTIONS' => 'Y',
            'IN_RSS' => 'N',
            'SORT' => 500,
            'LANG' => [
                'ru' => [
                    'NAME' => $this->phrase('BELVEB_JOB_INSTRUCTIONS_IBLOCK_TYPE_NAME'),
                    'SECTION_NAME' => $this->phrase('BELVEB_JOB_INSTRUCTIONS_IBLOCK_TYPE_SECTION'),
                    'ELEMENT_NAME' => $this->phrase('BELVEB_JOB_INSTRUCTIONS_IBLOCK_TYPE_ELEMENT'),
                ],
            ],
        ]);
        if ($added !== self::TYPE_ID && $added !== true) {
            throw new RuntimeException('Iblock type was not created. ' . $type->LAST_ERROR);
        }
    }

    private function findIblock(): ?int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => self::TYPE_ID,
            'CODE' => self::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            return null;
        }

        return (int) $found['ID'];
    }

    private function createIblock(): int
    {
        $iblock = new \CIBlock();
        $sites = $this->sites();
        $id = $iblock->Add([
            'ACTIVE' => 'Y',
            'NAME' => $this->phrase('BELVEB_JOB_INSTRUCTIONS_IBLOCK_NAME'),
            'CODE' => self::IBLOCK_CODE,
            'API_CODE' => self::API_CODE,
            'XML_ID' => self::IBLOCK_CODE,
            'IBLOCK_TYPE_ID' => self::TYPE_ID,
            'LID' => $sites,
            'SITE_ID' => $sites,
            'SORT' => 280,
            'GROUP_ID' => ['2' => 'R', '1' => 'X'],
            'RIGHTS_MODE' => 'S',
            'VERSION' => 2,
            'INDEX_ELEMENT' => 'N',
            'INDEX_SECTION' => 'N',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'LIST_MODE' => \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED,
            'LIST_PAGE_URL' => '',
            'DETAIL_PAGE_URL' => '',
            'SECTION_PAGE_URL' => '',
        ]);
        if (!$id) {
            throw new RuntimeException('Iblock was not created. ' . $this->lastError($iblock->LAST_ERROR));
        }

        return (int) $id;
    }

    /**
     * Visual-editor snippets only appear when the detail field is HTML.
     * Empty plain-text elements are switched; filled text is left as stored.
     */
    private function ensureHtmlDetail(int $iblockId): void
    {
        $current = \CIBlock::GetFields($iblockId);
        if (!is_array($current)) {
            $current = [];
        }

        \CIBlock::SetFields($iblockId, array_replace_recursive($current, [
            'DETAIL_TEXT_TYPE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => 'html',
            ],
        ]));

        $result = \CIBlockElement::GetList(
            ['ID' => 'ASC'],
            [
                'IBLOCK_ID' => $iblockId,
                'DETAIL_TEXT_TYPE' => 'text',
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            false,
            ['ID', 'DETAIL_TEXT']
        );
        if (!is_object($result)) {
            return;
        }

        $element = new \CIBlockElement();
        while ($row = $result->Fetch()) {
            if (!is_array($row) || trim((string) ($row['DETAIL_TEXT'] ?? '')) !== '') {
                continue;
            }
            $updated = $element->Update((int) $row['ID'], ['DETAIL_TEXT_TYPE' => 'html']);
            if (!$updated) {
                throw new RuntimeException('Detail text type was not updated. ' . $element->LAST_ERROR);
            }
        }
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function ensureProperty(int $iblockId, array $fields): void
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $fields['CODE'],
        ])->Fetch();
        if (is_array($found)) {
            return;
        }

        $fields['IBLOCK_ID'] = $iblockId;
        $property = new \CIBlockProperty();
        $id = $property->Add($fields);
        if (!$id) {
            throw new RuntimeException($fields['CODE'] . ' was not created. ' . $property->LAST_ERROR);
        }
    }

    /**
     * @return list<string>
     */
    private function sites(): array
    {
        $sites = [];
        $by = 'SORT';
        $order = 'ASC';
        $result = \CSite::GetList($by, $order, ['ACTIVE' => 'Y']);
        while ($site = $result->Fetch()) {
            if (!empty($site['LID'])) {
                $sites[] = (string) $site['LID'];
            }
        }

        if ($sites === []) {
            throw new RuntimeException($this->phrase('BELVEB_JOB_INSTRUCTIONS_NO_SITE'));
        }

        return $sites;
    }

    private function phrase(string $code): string
    {
        $message = Loc::getMessage($code);
        if (!is_string($message) || $message === '') {
            throw new RuntimeException('Missing phrase ' . $code);
        }

        return $message;
    }

    private function lastError(string $error): string
    {
        global $APPLICATION;
        $exception = is_object($APPLICATION) ? $APPLICATION->GetException() : null;
        $extra = is_object($exception) ? $exception->GetString() : '';

        return trim($error . ' ' . $extra);
    }
}
