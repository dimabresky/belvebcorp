<?php

namespace Belveb;

use Bitrix\Main\Loader;
use RuntimeException;

/**
 * Creates the shop sections and the products shown in the design.
 * A second run does not duplicate them.
 */
final class ShopCatalogSeeder
{
    /**
     * @return array{created: int}
     */
    public function seed(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }
        $iblockId = $this->productsId();
        if ($iblockId < 1) {
            throw new RuntimeException('Products iblock is missing.');
        }
        $sections = [];
        foreach ($this->sections() as $section) {
            $sections[$section['code']] = $this->ensureSection($iblockId, $section);
        }
        $created = 0;
        foreach ($this->products() as $product) {
            if ($this->ensureProduct($iblockId, $sections[$product['section']], $product)) {
                $created++;
            }
        }

        return ['created' => $created];
    }

    /**
     * @return list<array{code: string, name: string, sort: int}>
     */
    private function sections(): array
    {
        return [
            ['code' => 'clothes', 'name' => 'Одежда', 'sort' => 100],
            ['code' => 'souvenirs', 'name' => 'Сувениры', 'sort' => 200],
            ['code' => 'tech', 'name' => 'Техника', 'sort' => 300],
            ['code' => 'stationery', 'name' => 'Канцелярия', 'sort' => 400],
        ];
    }

    /**
     * @return list<array{code: string, name: string, section: string, model: string, preview: string, detail: string, price: int, discount: int, sort: int, image: string}>
     */
    private function products(): array
    {
        return [
            [
                'code' => 'hoodie',
                'name' => 'Худи с логотипом',
                'section' => 'clothes',
                'model' => 'Campus',
                'preview' => 'Тёплое худи из футера с начёсом с фирменным логотипом банка',
                'detail' => 'Тёплое худи из футера с начёсом, фирменный логотип банка на груди и рукаве. Подходит для корпоративных мероприятий и повседневной носки.',
                'price' => 350,
                'discount' => 20,
                'sort' => 100,
                'image' => 'shop-hoodie.png',
            ],
            [
                'code' => 'mug',
                'name' => 'Термокружка',
                'section' => 'souvenirs',
                'model' => 'Urban 500',
                'preview' => 'Металлическая термокружка объёмом 450 мл',
                'detail' => 'Металлическая термокружка объёмом 450 мл. Держит напиток горячим и подходит для рабочего дня.',
                'price' => 180,
                'discount' => 0,
                'sort' => 200,
                'image' => 'shop-mug.png',
            ],
            [
                'code' => 'powerbank',
                'name' => 'Повербанк',
                'section' => 'tech',
                'model' => 'Power 10000',
                'preview' => 'Компактный повербанк с поддержкой быстрой зарядки',
                'detail' => 'Компактный повербанк с поддержкой быстрой зарядки. Удобно брать с собой на встречи и в командировку.',
                'price' => 420,
                'discount' => 20,
                'sort' => 300,
                'image' => 'shop-powerbank.png',
            ],
            [
                'code' => 'notebook',
                'name' => 'Ежедневник',
                'section' => 'stationery',
                'model' => 'Daily A5',
                'preview' => 'Лаконичный ежедневник формата A5 в твёрдой обложке',
                'detail' => 'Лаконичный ежедневник формата A5 в твёрдой обложке. Для заметок, встреч и рабочих планов.',
                'price' => 90,
                'discount' => 0,
                'sort' => 400,
                'image' => 'shop-notebook.png',
            ],
        ];
    }

    /**
     * @param array{code: string, name: string, sort: int} $section
     */
    private function ensureSection(int $iblockId, array $section): int
    {
        $found = \CIBlockSection::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $section['code'],
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['ID'])->Fetch();
        if (is_array($found)) {
            return (int) $found['ID'];
        }
        $id = (int) (new \CIBlockSection())->Add([
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'NAME' => $section['name'],
            'CODE' => $section['code'],
            'SORT' => $section['sort'],
        ]);
        if ($id < 1) {
            throw new RuntimeException('Section was not created.');
        }

        return $id;
    }

    /**
     * @param array{code: string, name: string, model: string, preview: string, detail: string, price: int, discount: int, sort: int, image: string} $product
     */
    private function ensureProduct(int $iblockId, int $sectionId, array $product): bool
    {
        $found = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $product['code'],
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();
        if (is_array($found)) {
            return false;
        }
        $picture = \CFile::MakeFileArray($this->image($product['image']));
        $detail = \CFile::MakeFileArray($this->image($product['image']));
        if (!is_array($picture) || !is_array($detail)) {
            throw new RuntimeException('Product image was not found.');
        }
        $id = (int) (new \CIBlockElement())->Add([
            'IBLOCK_ID' => $iblockId,
            'IBLOCK_SECTION_ID' => $sectionId,
            'ACTIVE' => 'Y',
            'NAME' => $product['name'],
            'CODE' => $product['code'],
            'SORT' => $product['sort'],
            'PREVIEW_TEXT' => $product['preview'],
            'PREVIEW_TEXT_TYPE' => 'text',
            'DETAIL_TEXT' => $product['detail'],
            'DETAIL_TEXT_TYPE' => 'text',
            'PREVIEW_PICTURE' => $picture,
            'DETAIL_PICTURE' => $detail,
            'PROPERTY_VALUES' => [
                'MODEL' => $product['model'],
                'PRICE' => $product['price'],
                'DISCOUNT' => $product['discount'],
            ],
        ]);
        if ($id < 1) {
            throw new RuntimeException('Product was not created.');
        }

        return true;
    }

    private function productsId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => ShopIblockInstaller::TYPE_ID,
            'CODE' => ShopIblockInstaller::PRODUCTS_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();

        return is_array($found) ? (int) $found['ID'] : 0;
    }

    private function image(string $name): string
    {
        $path = dirname(__DIR__, 3) . '/templates/belvebcorp/images/' . $name;
        if (!is_file($path)) {
            throw new RuntimeException('Product image was not found.');
        }

        return $path;
    }
}
