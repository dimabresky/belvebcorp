<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the canteen iblock. A second run adds only missing fields.
 */
final class CanteenIblockInstaller
{
    public const TYPE_ID = 'belveb_canteen';

    public const IBLOCK_CODE = 'canteen';

    private const API_CODE = 'Canteen';

    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    public static function id(): int
    {
        if (!Loader::includeModule('iblock')) {
            return 0;
        }
        $found = \CIBlock::GetList([], [
            'TYPE' => self::TYPE_ID,
            'CODE' => self::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();

        return is_array($found) ? (int) $found['ID'] : 0;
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
        $found = self::id();
        $created = false;
        if ($found === 0) {
            $found = $this->createIblock();
            $created = true;
        }

        $sourceId = $this->ensureProperty($found, [
            'NAME' => $this->phrase('BELVEB_CANTEEN_PROP_SOURCE'),
            'HINT' => $this->phrase('BELVEB_CANTEEN_PROP_SOURCE_HINT'),
            'CODE' => 'SOURCE',
            'PROPERTY_TYPE' => 'F',
            'FILE_TYPE' => 'xlsx',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'SORT' => 100,
        ]);
        $errorId = $this->ensureProperty($found, [
            'NAME' => $this->phrase('BELVEB_CANTEEN_PROP_ERROR'),
            'CODE' => 'PARSE_ERROR',
            'PROPERTY_TYPE' => 'S',
            'ROW_COUNT' => 4,
            'COL_COUNT' => 60,
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'SORT' => 110,
        ]);
        $properties = ['SOURCE' => $sourceId, 'PARSE_ERROR' => $errorId];
        foreach ([
            'BREAKFAST' => ['BELVEB_CANTEEN_PROP_BREAKFAST_FROM', 'BELVEB_CANTEEN_PROP_BREAKFAST_TO', 'BELVEB_CANTEEN_PROP_BREAKFAST_DISHES', 200],
            'LUNCH' => ['BELVEB_CANTEEN_PROP_LUNCH_FROM', 'BELVEB_CANTEEN_PROP_LUNCH_TO', 'BELVEB_CANTEEN_PROP_LUNCH_DISHES', 300],
            'ALLDAY' => ['BELVEB_CANTEEN_PROP_ALLDAY_FROM', 'BELVEB_CANTEEN_PROP_ALLDAY_TO', 'BELVEB_CANTEEN_PROP_ALLDAY_DISHES', 400],
        ] as $code => [$fromPhrase, $toPhrase, $dishPhrase, $sort]) {
            $properties[$code . '_FROM'] = $this->ensureProperty($found, [
                'NAME' => $this->phrase($fromPhrase),
                'CODE' => $code . '_FROM',
                'PROPERTY_TYPE' => 'S',
                'IS_REQUIRED' => 'N',
                'MULTIPLE' => 'N',
                'SORT' => $sort,
            ]);
            $properties[$code . '_TO'] = $this->ensureProperty($found, [
                'NAME' => $this->phrase($toPhrase),
                'CODE' => $code . '_TO',
                'PROPERTY_TYPE' => 'S',
                'IS_REQUIRED' => 'N',
                'MULTIPLE' => 'N',
                'SORT' => $sort + 10,
            ]);
            $properties[$code . '_DISHES'] = $this->ensureProperty($found, [
                'NAME' => $this->phrase($dishPhrase),
                'CODE' => $code . '_DISHES',
                'PROPERTY_TYPE' => 'S',
                'USER_TYPE' => 'belveb_canteen_dish',
                'IS_REQUIRED' => 'N',
                'MULTIPLE' => 'Y',
                'MULTIPLE_CNT' => 5,
                'WITH_DESCRIPTION' => 'N',
                'SORT' => $sort + 20,
            ]);
        }
        $this->dropLegacy($found);
        $this->formTabs($found, $properties);

        return [
            'id' => $found,
            'created' => $created,
            'message' => $this->phrase($created ? 'BELVEB_CANTEEN_CREATED' : 'BELVEB_CANTEEN_EXISTS'),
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
            'SECTIONS' => 'N',
            'IN_RSS' => 'N',
            'SORT' => 500,
            'LANG' => [
                'ru' => [
                    'NAME' => $this->phrase('BELVEB_CANTEEN_IBLOCK_TYPE_NAME'),
                    'SECTION_NAME' => $this->phrase('BELVEB_CANTEEN_IBLOCK_TYPE_SECTION'),
                    'ELEMENT_NAME' => $this->phrase('BELVEB_CANTEEN_IBLOCK_TYPE_ELEMENT'),
                ],
            ],
        ]);
        if ($added !== self::TYPE_ID && $added !== true) {
            throw new RuntimeException('Iblock type was not created. ' . $type->LAST_ERROR);
        }
    }

    private function createIblock(): int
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
            throw new RuntimeException($this->phrase('BELVEB_CANTEEN_NO_SITE'));
        }

        $iblock = new \CIBlock();
        $id = $iblock->Add([
            'ACTIVE' => 'Y',
            'NAME' => $this->phrase('BELVEB_CANTEEN_IBLOCK_NAME'),
            'CODE' => self::IBLOCK_CODE,
            'API_CODE' => self::API_CODE,
            'XML_ID' => self::IBLOCK_CODE,
            'IBLOCK_TYPE_ID' => self::TYPE_ID,
            'LID' => $sites,
            'SITE_ID' => $sites,
            'SORT' => 100,
            'GROUP_ID' => ['2' => 'R', '1' => 'X'],
            'RIGHTS_MODE' => 'S',
            'VERSION' => 2,
            'INDEX_ELEMENT' => 'N',
            'INDEX_SECTION' => 'N',
        ]);
        if (!$id) {
            throw new RuntimeException('Iblock was not created. ' . $iblock->LAST_ERROR);
        }

        return (int) $id;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function ensureProperty(int $iblockId, array $fields): int
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $fields['CODE'],
        ])->Fetch();
        $property = new \CIBlockProperty();
        if (is_array($found)) {
            $update = [];
            foreach (['NAME', 'HINT', 'ROW_COUNT', 'COL_COUNT', 'USER_TYPE', 'MULTIPLE', 'MULTIPLE_CNT', 'WITH_DESCRIPTION'] as $key) {
                if (isset($fields[$key]) && (string) ($found[$key] ?? '') !== (string) $fields[$key]) {
                    $update[$key] = $fields[$key];
                }
            }
            if ($update !== [] && !$property->Update((int) $found['ID'], $update)) {
                throw new RuntimeException($fields['CODE'] . ' was not updated. ' . $property->LAST_ERROR);
            }

            return (int) $found['ID'];
        }
        $fields['IBLOCK_ID'] = $iblockId;
        $id = $property->Add($fields);
        if (!$id) {
            throw new RuntimeException($fields['CODE'] . ' was not created. ' . $property->LAST_ERROR);
        }

        return (int) $id;
    }

    private function dropLegacy(int $iblockId): void
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'DISHES',
        ])->Fetch();
        if (is_array($found)) {
            \CIBlockProperty::Delete((int) $found['ID']);
        }
    }

    /**
     * @param array<string, int> $properties
     */
    private function formTabs(int $iblockId, array $properties): void
    {
        if (!class_exists('CAdminFormSettings')) {
            require_once rtrim((string) $_SERVER['DOCUMENT_ROOT'], '/') . '/bitrix/modules/main/interface/admin_form.php';
        }
        $formId = 'form_element_' . $iblockId;
        $connection = \Bitrix\Main\Application::getConnection();
        $connection->queryExecute(
            "DELETE FROM b_user_option WHERE CATEGORY='form' AND NAME='" . $connection->getSqlHelper()->forSql($formId) . "'"
        );
        $property = static fn (string $code): string => 'PROPERTY_' . $properties[$code];
        \CAdminFormSettings::setTabsArray($formId, [
            'edit1' => [
                'TAB' => 'Элемент',
                'FIELDS' => [
                    'ID' => 'ID',
                    'DATE_CREATE' => 'Создан',
                    'TIMESTAMP_X' => 'Изменён',
                    'ACTIVE' => 'Активность',
                    'ACTIVE_FROM' => 'Дата меню',
                    'NAME' => '*Название',
                    'SORT' => 'Сортировка',
                    $property('SOURCE') => $this->phrase('BELVEB_CANTEEN_PROP_SOURCE'),
                    $property('PARSE_ERROR') => $this->phrase('BELVEB_CANTEEN_PROP_ERROR'),
                ],
            ],
            'cedit1' => [
                'TAB' => 'Завтрак',
                'FIELDS' => [
                    $property('BREAKFAST_FROM') => $this->phrase('BELVEB_CANTEEN_PROP_BREAKFAST_FROM'),
                    $property('BREAKFAST_TO') => $this->phrase('BELVEB_CANTEEN_PROP_BREAKFAST_TO'),
                    $property('BREAKFAST_DISHES') => $this->phrase('BELVEB_CANTEEN_PROP_BREAKFAST_DISHES'),
                ],
            ],
            'cedit2' => [
                'TAB' => 'Обед',
                'FIELDS' => [
                    $property('LUNCH_FROM') => $this->phrase('BELVEB_CANTEEN_PROP_LUNCH_FROM'),
                    $property('LUNCH_TO') => $this->phrase('BELVEB_CANTEEN_PROP_LUNCH_TO'),
                    $property('LUNCH_DISHES') => $this->phrase('BELVEB_CANTEEN_PROP_LUNCH_DISHES'),
                ],
            ],
            'cedit3' => [
                'TAB' => 'Весь день',
                'FIELDS' => [
                    $property('ALLDAY_FROM') => $this->phrase('BELVEB_CANTEEN_PROP_ALLDAY_FROM'),
                    $property('ALLDAY_TO') => $this->phrase('BELVEB_CANTEEN_PROP_ALLDAY_TO'),
                    $property('ALLDAY_DISHES') => $this->phrase('BELVEB_CANTEEN_PROP_ALLDAY_DISHES'),
                ],
            ],
        ], true);
    }

    private function phrase(string $code): string
    {
        $message = (string) Loc::getMessage($code);

        return $message !== '' ? $message : $code;
    }
}
