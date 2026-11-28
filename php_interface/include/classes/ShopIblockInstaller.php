<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the shop iblock type and the product and order iblocks.
 * A second run adds only what is missing.
 */
final class ShopIblockInstaller
{
    public const TYPE_ID = 'belveb_shop';

    public const PRODUCTS_CODE = 'belveb_shop_products';

    public const ORDERS_CODE = 'belveb_shop_orders';

    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * @return array{products: int, orders: int, created: bool, message: string}
     */
    public function install(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $this->installType();
        $products = $this->ensureIblock(self::PRODUCTS_CODE, 'ShopProducts', 'BELVEB_SHOP_PRODUCTS_NAME', true, ['2' => 'R', '1' => 'X']);
        $orders = $this->ensureIblock(self::ORDERS_CODE, 'ShopOrders', 'BELVEB_SHOP_ORDERS_NAME', false, ['2' => 'D', '1' => 'X']);
        $this->ensureProperty($products['id'], [
            'NAME' => $this->phrase('BELVEB_SHOP_PROP_MODEL'),
            'CODE' => 'MODEL',
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => 'N',
            'SORT' => 100,
        ]);
        $this->ensureProperty($products['id'], [
            'NAME' => $this->phrase('BELVEB_SHOP_PROP_PRICE'),
            'CODE' => 'PRICE',
            'PROPERTY_TYPE' => 'N',
            'IS_REQUIRED' => 'N',
            'SORT' => 200,
        ]);
        $this->ensureProperty($products['id'], [
            'NAME' => $this->phrase('BELVEB_SHOP_PROP_DISCOUNT'),
            'CODE' => 'DISCOUNT',
            'PROPERTY_TYPE' => 'N',
            'IS_REQUIRED' => 'N',
            'SORT' => 300,
        ]);
        $this->ensureList($products['id'], [
            'NAME' => $this->phrase('BELVEB_SHOP_PROP_CURRENCY'),
            'CODE' => 'CURRENCY',
            'SORT' => 250,
        ], [
            ['VALUE' => $this->phrase('BELVEB_SHOP_CURRENCY_POINTS'), 'XML_ID' => 'points', 'DEF' => 'Y', 'SORT' => 100],
            ['VALUE' => $this->phrase('BELVEB_SHOP_CURRENCY_BYN'), 'XML_ID' => 'byn', 'DEF' => 'N', 'SORT' => 200],
        ]);
        $this->ensureProperty($orders['id'], [
            'NAME' => $this->phrase('BELVEB_SHOP_PROP_PRODUCT'),
            'CODE' => 'PRODUCT',
            'PROPERTY_TYPE' => 'E',
            'LINK_IBLOCK_ID' => $products['id'],
            'IS_REQUIRED' => 'Y',
            'SORT' => 100,
        ]);
        $this->ensureProperty($orders['id'], [
            'NAME' => $this->phrase('BELVEB_SHOP_PROP_FIO'),
            'CODE' => 'FIO',
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => 'Y',
            'SORT' => 200,
        ]);
        $this->ensureProperty($orders['id'], [
            'NAME' => $this->phrase('BELVEB_SHOP_PROP_PHONE'),
            'CODE' => 'PHONE',
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => 'Y',
            'SORT' => 300,
        ]);
        $this->ensureProperty($orders['id'], [
            'NAME' => $this->phrase('BELVEB_SHOP_PROP_EMAIL'),
            'CODE' => 'EMAIL',
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => 'N',
            'SORT' => 400,
        ]);
        $this->ensureProperty($orders['id'], [
            'NAME' => $this->phrase('BELVEB_SHOP_PROP_USER'),
            'CODE' => 'USER',
            'PROPERTY_TYPE' => 'N',
            'IS_REQUIRED' => 'N',
            'SORT' => 500,
        ]);

        $created = $products['created'] || $orders['created'];

        return [
            'products' => $products['id'],
            'orders' => $orders['id'],
            'created' => $created,
            'message' => $this->phrase($created ? 'BELVEB_SHOP_CREATED' : 'BELVEB_SHOP_EXISTS'),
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
                    'NAME' => $this->phrase('BELVEB_SHOP_TYPE_NAME'),
                    'SECTION_NAME' => $this->phrase('BELVEB_SHOP_TYPE_SECTION'),
                    'ELEMENT_NAME' => $this->phrase('BELVEB_SHOP_TYPE_ELEMENT'),
                ],
            ],
        ]);
        if ($added !== self::TYPE_ID && $added !== true) {
            throw new RuntimeException('Iblock type was not created. ' . $type->LAST_ERROR);
        }
    }

    /**
     * @param array<string, string> $groups
     * @return array{id: int, created: bool}
     */
    private function ensureIblock(string $code, string $apiCode, string $namePhrase, bool $sections, array $groups): array
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => self::TYPE_ID,
            'CODE' => $code,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (is_array($found)) {
            $id = (int) $found['ID'];
            \CIBlock::SetPermission($id, $groups);

            return ['id' => $id, 'created' => false];
        }
        $iblock = new \CIBlock();
        $sites = $this->sites();
        $id = (int) $iblock->Add([
            'ACTIVE' => 'Y',
            'NAME' => $this->phrase($namePhrase),
            'CODE' => $code,
            'API_CODE' => $apiCode,
            'XML_ID' => $code,
            'IBLOCK_TYPE_ID' => self::TYPE_ID,
            'LID' => $sites,
            'SITE_ID' => $sites,
            'SORT' => 500,
            'GROUP_ID' => $groups,
            'RIGHTS_MODE' => 'S',
            'VERSION' => 2,
            'INDEX_ELEMENT' => 'N',
            'INDEX_SECTION' => $sections ? 'Y' : 'N',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'SECTIONS' => $sections ? 'Y' : 'N',
        ]);
        if ($id < 1) {
            throw new RuntimeException('Iblock was not created. ' . $iblock->LAST_ERROR);
        }

        return ['id' => $id, 'created' => true];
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
        $fields['ACTIVE'] = 'Y';
        $fields['MULTIPLE'] = 'N';
        $id = (int) (new \CIBlockProperty())->Add($fields);
        if ($id < 1) {
            throw new RuntimeException('Property was not created.');
        }
    }

    /**
     * @param array<string, mixed> $fields
     * @param list<array{VALUE: string, XML_ID: string, DEF: string, SORT: int}> $enums
     */
    private function ensureList(int $iblockId, array $fields, array $enums): void
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $fields['CODE'],
        ])->Fetch();
        $propertyId = is_array($found) ? (int) $found['ID'] : 0;
        if ($propertyId < 1) {
            $fields['IBLOCK_ID'] = $iblockId;
            $fields['ACTIVE'] = 'Y';
            $fields['MULTIPLE'] = 'N';
            $fields['PROPERTY_TYPE'] = 'L';
            $fields['LIST_TYPE'] = 'L';
            $fields['IS_REQUIRED'] = 'N';
            $propertyId = (int) (new \CIBlockProperty())->Add($fields);
            if ($propertyId < 1) {
                throw new RuntimeException('Property was not created.');
            }
        }
        foreach ($enums as $enum) {
            $exists = \CIBlockPropertyEnum::GetList([], [
                'PROPERTY_ID' => $propertyId,
                'XML_ID' => $enum['XML_ID'],
            ])->Fetch();
            if (is_array($exists)) {
                continue;
            }
            $enumId = (int) \CIBlockPropertyEnum::Add([
                'PROPERTY_ID' => $propertyId,
                'VALUE' => $enum['VALUE'],
                'XML_ID' => $enum['XML_ID'],
                'DEF' => $enum['DEF'],
                'SORT' => $enum['SORT'],
            ]);
            if ($enumId < 1) {
                throw new RuntimeException('Currency option was not created.');
            }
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
            throw new RuntimeException($this->phrase('BELVEB_SHOP_NO_SITE'));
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
}
