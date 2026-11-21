<?php

namespace Belveb;

use Belveb\Vacancies\Iblocks;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the career iblock type, both iblocks, their fields and the HR rights.
 * A second run adds only what is missing.
 */
final class VacanciesIblockInstaller
{
    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * @return array{departments: array{id: int, created: bool}, vacancies: array{id: int, created: bool}, sections: list<string>, properties: list<string>, messages: list<string>}
     */
    public function install(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $messages = $this->installType();
        $departments = $this->ensureIblock(Iblocks::DEPARTMENTS_CODE, 'VacancyDepartments', 'BELVEB_VACANCIES_DEPARTMENTS_IBLOCK_NAME', false);
        $vacancies = $this->ensureIblock(Iblocks::VACANCIES_CODE, 'Vacancies', 'BELVEB_VACANCIES_IBLOCK_NAME', true);
        $sections = $this->ensureSections($vacancies['id'], $messages);
        $properties = $this->ensureProperties($departments['id'], $vacancies['id'], $messages);
        $groupId = VacanciesInstaller::groupId();
        if ($groupId === null) {
            $messages[] = $this->phrase('BELVEB_VACANCIES_GROUP_PENDING');
        }
        $this->grant($departments['id'], $groupId);
        $this->grant($vacancies['id'], $groupId);

        return [
            'departments' => $departments,
            'vacancies' => $vacancies,
            'sections' => $sections,
            'properties' => $properties,
            'messages' => $messages,
        ];
    }

    /**
     * @return list<string>
     */
    private function installType(): array
    {
        $found = \CIBlockType::GetByID(Iblocks::TYPE_ID)->Fetch();
        $type = new \CIBlockType();
        if (is_array($found)) {
            if ((string) ($found['SECTIONS'] ?? '') === 'Y') {
                return [];
            }
            if (!$type->Update(Iblocks::TYPE_ID, ['SECTIONS' => 'Y'])) {
                throw new RuntimeException('Iblock type sections were not enabled. ' . $type->LAST_ERROR);
            }

            return [$this->phrase('BELVEB_VACANCIES_TYPE_SECTIONS')];
        }

        $added = $type->Add([
            'ID' => Iblocks::TYPE_ID,
            'SECTIONS' => 'Y',
            'IN_RSS' => 'N',
            'SORT' => 500,
            'LANG' => [
                'ru' => [
                    'NAME' => $this->phrase('BELVEB_VACANCIES_IBLOCK_TYPE_NAME'),
                    'SECTION_NAME' => $this->phrase('BELVEB_VACANCIES_IBLOCK_TYPE_SECTION'),
                    'ELEMENT_NAME' => $this->phrase('BELVEB_VACANCIES_IBLOCK_TYPE_ELEMENT'),
                ],
            ],
        ]);
        if ($added !== Iblocks::TYPE_ID && $added !== true) {
            throw new RuntimeException('Iblock type was not created. ' . $type->LAST_ERROR);
        }

        return [];
    }

    /**
     * @return array{id: int, created: bool}
     */
    private function ensureIblock(string $code, string $apiCode, string $namePhrase, bool $sections): array
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => Iblocks::TYPE_ID,
            'CODE' => $code,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        $created = false;
        if (is_array($found)) {
            $id = (int) $found['ID'];
        } else {
            $id = $this->createIblock($code, $apiCode, $namePhrase);
            $created = true;
        }
        $this->ensureCombinedList($id);
        $this->ensureFields($id, $sections);

        return ['id' => $id, 'created' => $created];
    }

    private function createIblock(string $code, string $apiCode, string $namePhrase): int
    {
        $iblock = new \CIBlock();
        $sites = $this->sites();
        $id = (int) $iblock->Add([
            'ACTIVE' => 'Y',
            'NAME' => $this->phrase($namePhrase),
            'CODE' => $code,
            'API_CODE' => $apiCode,
            'XML_ID' => $code,
            'IBLOCK_TYPE_ID' => Iblocks::TYPE_ID,
            'LID' => $sites,
            'SITE_ID' => $sites,
            'SORT' => 500,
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
        if ($id < 1) {
            throw new RuntimeException('Iblock was not created. ' . $this->lastError($iblock->LAST_ERROR));
        }

        return $id;
    }

    private function ensureCombinedList(int $iblockId): void
    {
        $found = \CIBlock::GetList([], [
            'ID' => $iblockId,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (is_array($found) && (string) ($found['LIST_MODE'] ?? '') === \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED) {
            return;
        }
        $iblock = new \CIBlock();
        if (!$iblock->Update($iblockId, ['LIST_MODE' => \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED])) {
            throw new RuntimeException('List mode was not set. ' . $this->lastError($iblock->LAST_ERROR));
        }
    }

    private function ensureFields(int $iblockId, bool $sections): void
    {
        $fields = \CIBlock::GetFields($iblockId);
        if (!is_array($fields)) {
            throw new RuntimeException('Iblock fields were not loaded.');
        }
        \CIBlock::SetFields($iblockId, array_replace_recursive($fields, [
            'NAME' => [
                'IS_REQUIRED' => 'Y',
            ],
            'ACTIVE' => [
                'DEFAULT_VALUE' => 'Y',
            ],
            'SORT' => [
                'DEFAULT_VALUE' => '500',
            ],
            'CODE' => [
                'IS_REQUIRED' => 'N',
                'DEFAULT_VALUE' => [
                    'UNIQUE' => 'N',
                    'TRANSLITERATION' => 'N',
                    'TRANS_LEN' => 100,
                    'TRANS_CASE' => 'L',
                    'TRANS_SPACE' => '-',
                    'TRANS_OTHER' => '-',
                    'TRANS_EAT' => 'Y',
                    'USE_GOOGLE' => 'N',
                ],
            ],
            'IBLOCK_SECTION' => [
                'IS_REQUIRED' => $sections ? 'Y' : 'N',
            ],
        ]));
    }

    /**
     * @param list<string> $messages
     * @return list<string>
     */
    private function ensureSections(int $iblockId, array &$messages): array
    {
        $created = [];
        foreach ([
            Iblocks::SECTION_CENTRAL => [100, 'BELVEB_VACANCIES_SECTION_CENTRAL'],
            Iblocks::SECTION_SERVICE => [200, 'BELVEB_VACANCIES_SECTION_SERVICE'],
        ] as $code => $section) {
            $id = $this->ensureSection($iblockId, $code, $section[0], $this->phrase($section[1]), $created);
            $messages[] = 'section ' . $code . '=' . $id;
        }

        return $created;
    }

    /**
     * @param list<string> $created
     */
    private function ensureSection(int $iblockId, string $code, int $sort, string $name, array &$created): int
    {
        $found = \CIBlockSection::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $code,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['ID'])->Fetch();
        if (is_array($found)) {
            return (int) $found['ID'];
        }
        $section = new \CIBlockSection();
        $id = (int) $section->Add([
            'ACTIVE' => 'Y',
            'IBLOCK_ID' => $iblockId,
            'NAME' => $name,
            'CODE' => $code,
            'SORT' => $sort,
        ]);
        if ($id < 1) {
            throw new RuntimeException('Section was not created. ' . $section->LAST_ERROR);
        }
        $created[] = $code;

        return $id;
    }

    /**
     * @param list<string> $messages
     * @return list<string>
     */
    private function ensureProperties(int $departmentsId, int $vacanciesId, array &$messages): array
    {
        $created = [];
        $responsibleType = $this->responsibleUserType();
        foreach ($this->properties($departmentsId, $responsibleType) as $fields) {
            if ($this->ensureProperty($vacanciesId, $fields)) {
                $created[] = (string) $fields['CODE'];
            }
        }
        $stored = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $vacanciesId,
            'CODE' => 'RESPONSIBLE',
        ])->Fetch();
        $messages[] = 'RESPONSIBLE=' . (string) (is_array($stored) ? ($stored['USER_TYPE'] ?? '') : $responsibleType);

        return $created;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function ensureProperty(int $iblockId, array $fields): bool
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $fields['CODE'],
        ])->Fetch();
        if (is_array($found)) {
            $this->ensureEnum((int) $found['ID'], $fields);

            return false;
        }
        $fields['IBLOCK_ID'] = $iblockId;
        $property = new \CIBlockProperty();
        $id = (int) $property->Add($fields);
        if ($id < 1) {
            throw new RuntimeException((string) $fields['CODE'] . ' was not created. ' . $property->LAST_ERROR);
        }

        return true;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function ensureEnum(int $propertyId, array $fields): void
    {
        $values = $fields['VALUES'] ?? null;
        if (!is_array($values)) {
            return;
        }
        foreach ($values as $value) {
            if (!is_array($value) || (string) ($value['XML_ID'] ?? '') === '') {
                continue;
            }
            $found = \CIBlockPropertyEnum::GetList([], [
                'PROPERTY_ID' => $propertyId,
                'XML_ID' => $value['XML_ID'],
            ])->Fetch();
            if (is_array($found)) {
                continue;
            }
            $added = \CIBlockPropertyEnum::Add([
                'PROPERTY_ID' => $propertyId,
                'VALUE' => (string) ($value['VALUE'] ?? ''),
                'XML_ID' => (string) $value['XML_ID'],
                'SORT' => (int) ($value['SORT'] ?? 100),
                'DEF' => (string) ($value['DEF'] ?? 'N'),
            ]);
            if (!$added) {
                throw new RuntimeException('Enum value was not created.');
            }
        }
    }

    private function responsibleUserType(): string
    {
        $types = \CIBlockProperty::GetUserType();
        if (is_array($types) && isset($types['employee'])) {
            return 'employee';
        }

        return 'UserID';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function properties(int $departmentsId, string $responsibleType): array
    {
        $html = [
            'TYPE' => 'HTML',
            'TEXT' => '',
        ];

        return [
            $this->property('DEPARTMENT', 110, 'E', 'Y', [
                'LINK_IBLOCK_ID' => $departmentsId,
            ]),
            $this->property('CITY', 120, 'S', 'Y'),
            $this->property('LOCATION', 130, 'S', 'N'),
            $this->property('DATE', 140, 'S', 'Y', ['USER_TYPE' => 'Date']),
            $this->property('IS_MANAGERIAL', 150, 'L', 'N', [
                'LIST_TYPE' => 'C',
                'VALUES' => [[
                    'XML_ID' => 'Y',
                    'VALUE' => $this->phrase('BELVEB_VACANCIES_PROP_IS_MANAGERIAL_VALUE'),
                    'DEF' => 'N',
                    'SORT' => 100,
                ]],
            ]),
            $this->property('RESPONSIBLE', 160, 'S', 'Y', ['USER_TYPE' => $responsibleType]),
            $this->property('RESPONSE_EMAIL', 170, 'S', 'N'),
            $this->property('TASKS', 200, 'S', 'Y', [
                'USER_TYPE' => 'HTML',
                'DEFAULT_VALUE' => $html,
            ]),
            $this->property('REQUIREMENTS', 210, 'S', 'Y', [
                'USER_TYPE' => 'HTML',
                'DEFAULT_VALUE' => $html,
            ]),
            $this->property('COMPETENCIES', 220, 'S', 'N', [
                'USER_TYPE' => 'HTML',
                'DEFAULT_VALUE' => $html,
            ]),
            $this->property('OFFER', 230, 'S', 'N', [
                'USER_TYPE' => 'HTML',
                'DEFAULT_VALUE' => $html,
            ]),
            $this->property('DOCUMENTS', 300, 'F', 'N', [
                'MULTIPLE' => 'Y',
                'MULTIPLE_CNT' => 3,
                'FILE_TYPE' => 'doc, docx, pdf, xls, xlsx',
                'WITH_DESCRIPTION' => 'Y',
            ]),
        ];
    }

    /**
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private function property(string $code, int $sort, string $type, string $required, array $extra = []): array
    {
        return array_merge([
            'NAME' => $this->phrase('BELVEB_VACANCIES_PROP_' . $code . '_NAME'),
            'HINT' => $this->phrase('BELVEB_VACANCIES_PROP_' . $code . '_HINT'),
            'CODE' => $code,
            'PROPERTY_TYPE' => $type,
            'IS_REQUIRED' => $required,
            'MULTIPLE' => 'N',
            'SORT' => $sort,
        ], $extra);
    }

    private function grant(int $iblockId, ?int $groupId): void
    {
        $current = \CIBlock::GetGroupPermissions($iblockId);
        $merged = [];
        if (is_array($current)) {
            foreach ($current as $group => $right) {
                $merged[(string) $group] = (string) $right;
            }
        }
        $merged['2'] = 'R';
        $merged['1'] = 'X';
        if ($groupId !== null) {
            $merged[(string) $groupId] = 'W';
        }
        \CIBlock::SetPermission($iblockId, $merged);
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
            throw new RuntimeException('No active site for the vacancies iblocks');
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
        $extra = is_object($exception) ? (string) $exception->GetString() : '';

        return trim($error . ' ' . $extra);
    }
}
