<?php

namespace Belveb\Shop;

use Belveb\ShopIblockInstaller;
use Bitrix\Main\Loader;
use RuntimeException;

/**
 * Reads shop products and stores an order.
 */
final class Catalog
{
    public static function points(int $count): string
    {
        $tail = abs($count) % 100;
        $last = $tail % 10;
        $word = 'баллов';
        if ($tail <= 10 || $tail >= 20) {
            if ($last === 1) {
                $word = 'балл';
            } elseif ($last > 1 && $last < 5) {
                $word = 'балла';
            }
        }

        return $count . ' ' . $word;
    }

    public static function money(int $count, string $currency): string
    {
        if ($currency === 'byn') {
            return $count . ' ƃ';
        }

        return self::points($count);
    }

    public static function rich(string $text, string $type): string
    {
        if (strtolower($type) === 'html') {
            return $text;
        }

        return nl2br(htmlspecialcharsbx($text), false);
    }

    public static function plain(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return htmlspecialcharsbx($text);
    }

    public static function sale(int $price, int $discount): int
    {
        if ($price < 1 || $discount < 1) {
            return max(0, $price);
        }
        if ($discount > 100) {
            $discount = 100;
        }

        return (int) round($price * (100 - $discount) / 100);
    }

    /**
     * @return list<array{ID: int, CODE: string, NAME: string}>
     */
    public function sections(): array
    {
        $iblockId = $this->productsId();
        if ($iblockId < 1) {
            return [];
        }
        $sections = [];
        $result = \CIBlockSection::GetList(['SORT' => 'ASC', 'NAME' => 'ASC'], [
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['ID', 'CODE', 'NAME']);
        while ($row = $result->Fetch()) {
            $code = (string) $row['CODE'];
            if ($code === '') {
                continue;
            }
            $sections[] = [
                'ID' => (int) $row['ID'],
                'CODE' => $code,
                'NAME' => (string) $row['NAME'],
            ];
        }

        return $sections;
    }

    /**
     * @return array{SECTIONS: list<array{ID: int, CODE: string, NAME: string}>, GROUPS: array<string, list<array<string, mixed>>>}
     */
    public function homeGroups(int $limit = 4): array
    {
        $sections = $this->sections();
        $codes = [];
        $groups = ['' => []];
        foreach ($sections as $section) {
            $codes[$section['ID']] = $section['CODE'];
            $groups[$section['CODE']] = [];
        }
        foreach ($this->products('', 'popular') as $item) {
            if (count($groups['']) < $limit) {
                $groups[''][] = $item;
            }
            $code = $codes[(int) ($item['SECTION_ID'] ?? 0)] ?? '';
            if ($code !== '' && count($groups[$code]) < $limit) {
                $groups[$code][] = $item;
            }
        }

        return [
            'SECTIONS' => $sections,
            'GROUPS' => $groups,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function products(string $section, string $sort, int $limit = 0): array
    {
        $iblockId = $this->productsId();
        if ($iblockId < 1) {
            return [];
        }
        $filter = [
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ];
        $sectionId = $this->sectionId($iblockId, $section);
        if ($sectionId > 0) {
            $filter['SECTION_ID'] = $sectionId;
        }
        $order = $this->order($sort);
        $nav = $limit > 0 ? ['nTopCount' => $limit] : false;
        $result = \CIBlockElement::GetList($order, $filter, false, $nav, [
            'ID',
            'NAME',
            'CODE',
            'PREVIEW_TEXT',
            'PREVIEW_TEXT_TYPE',
            'PREVIEW_PICTURE',
            'IBLOCK_SECTION_ID',
            'PROPERTY_MODEL',
            'PROPERTY_PRICE',
            'PROPERTY_DISCOUNT',
            'PROPERTY_CURRENCY',
        ]);
        $items = [];
        while ($row = $result->Fetch()) {
            $items[] = $this->card($row);
        }

        return $items;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function product(string $code): ?array
    {
        if ($code === '' || !preg_match('/^[a-z0-9-]{1,100}$/', $code)) {
            return null;
        }
        $iblockId = $this->productsId();
        if ($iblockId < 1) {
            return null;
        }
        $row = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'CODE' => $code,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], [
            'ID',
            'NAME',
            'CODE',
            'PREVIEW_TEXT',
            'PREVIEW_TEXT_TYPE',
            'DETAIL_TEXT',
            'DETAIL_TEXT_TYPE',
            'DETAIL_PICTURE',
            'PREVIEW_PICTURE',
            'IBLOCK_SECTION_ID',
            'PROPERTY_MODEL',
            'PROPERTY_PRICE',
            'PROPERTY_DISCOUNT',
            'PROPERTY_CURRENCY',
        ])->Fetch();
        if (!is_array($row)) {
            return null;
        }
        $card = $this->card($row);
        $card['DETAIL'] = trim((string) $row['DETAIL_TEXT']);
        $card['DETAIL_TYPE'] = (string) ($row['DETAIL_TEXT_TYPE'] ?? 'text');
        $detail = (int) $row['DETAIL_PICTURE'];
        if ($detail > 0) {
            $path = (string) \CFile::GetPath($detail);
            if ($path !== '') {
                $card['IMAGE'] = $path;
            }
        }

        return $card;
    }

    /**
     * @param array<string, mixed> $product
     * @return list<array<string, mixed>>
     */
    public function related(array $product, int $limit = 4): array
    {
        $related = [];
        $seen = [(int) $product['ID'] => true];
        $groups = [
            $this->products((string) ($product['SECTION_CODE'] ?? ''), 'popular', $limit + 1),
            $this->products('', 'popular', $limit + 1),
        ];
        foreach ($groups as $items) {
            foreach ($items as $item) {
                $id = (int) $item['ID'];
                if (isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                $related[] = $item;
                if (count($related) >= $limit) {
                    return $related;
                }
            }
        }

        return $related;
    }

    /**
     * @return array{FIO: string, PHONE: string, EMAIL: string}
     */
    public function buyer(int $userId): array
    {
        $empty = ['FIO' => '', 'PHONE' => '', 'EMAIL' => ''];
        if ($userId < 1) {
            return $empty;
        }
        $user = \CUser::GetByID($userId)->Fetch();
        if (!is_array($user)) {
            return $empty;
        }
        $fio = trim(implode(' ', array_filter([
            trim((string) ($user['LAST_NAME'] ?? '')),
            trim((string) ($user['NAME'] ?? '')),
            trim((string) ($user['SECOND_NAME'] ?? '')),
        ], static function (string $part): bool {
            return $part !== '';
        })));
        $phone = '';
        foreach (['PERSONAL_MOBILE', 'PERSONAL_PHONE', 'WORK_PHONE', 'UF_INNER_PHONE'] as $field) {
            $value = trim((string) ($user[$field] ?? ''));
            if ($value !== '') {
                $phone = $value;
                break;
            }
        }

        return [
            'FIO' => $fio,
            'PHONE' => $phone,
            'EMAIL' => trim((string) ($user['EMAIL'] ?? '')),
        ];
    }

    /**
     * @param array{fio: string, phone: string, email: string} $fields
     */
    public function placeOrder(int $userId, int $productId, array $fields): int
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('failed');
        }
        $productsId = $this->productsId();
        $ordersId = $this->ordersId();
        if ($productsId < 1 || $ordersId < 1 || $productId < 1) {
            throw new RuntimeException('failed');
        }
        $product = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $productsId,
            'ID' => $productId,
            'ACTIVE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID', 'NAME'])->Fetch();
        if (!is_array($product)) {
            throw new RuntimeException('failed');
        }
        $fio = trim($fields['fio']);
        $phone = trim($fields['phone']);
        $email = trim($fields['email']);
        if ($fio === '' || $phone === '') {
            throw new RuntimeException('required');
        }
        if (mb_strlen($fio) > 200 || mb_strlen($phone) > 40 || mb_strlen($email) > 200) {
            throw new RuntimeException('failed');
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('email');
        }
        $id = (int) (new \CIBlockElement())->Add([
            'IBLOCK_ID' => $ordersId,
            'ACTIVE' => 'Y',
            'NAME' => (string) $product['NAME'],
            'PROPERTY_VALUES' => [
                'PRODUCT' => $productId,
                'FIO' => $fio,
                'PHONE' => $phone,
                'EMAIL' => $email,
                'USER' => $userId,
            ],
        ]);
        if ($id < 1) {
            throw new RuntimeException('failed');
        }

        return $id;
    }

    /**
     * @var array<int, string>
     */
    private array $currencies = [];

    private function currency(int $enumId): string
    {
        if ($enumId < 1) {
            return 'points';
        }
        if ($this->currencies === []) {
            $list = \CIBlockPropertyEnum::GetList([], [
                'IBLOCK_ID' => $this->productsId(),
                'CODE' => 'CURRENCY',
            ]);
            while ($enum = $list->Fetch()) {
                $this->currencies[(int) $enum['ID']] = (string) $enum['XML_ID'];
            }
        }

        return ($this->currencies[$enumId] ?? '') === 'byn' ? 'byn' : 'points';
    }

    public function productsId(): int
    {
        return $this->iblockId(ShopIblockInstaller::PRODUCTS_CODE);
    }

    public function ordersId(): int
    {
        return $this->iblockId(ShopIblockInstaller::ORDERS_CODE);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function card(array $row): array
    {
        $picture = (int) $row['PREVIEW_PICTURE'];
        $sectionId = (int) $row['IBLOCK_SECTION_ID'];

        return [
            'ID' => (int) $row['ID'],
            'NAME' => (string) $row['NAME'],
            'CODE' => (string) $row['CODE'],
            'PREVIEW' => trim((string) $row['PREVIEW_TEXT']),
            'PREVIEW_TYPE' => (string) ($row['PREVIEW_TEXT_TYPE'] ?? 'text'),
            'IMAGE' => $picture > 0 ? (string) \CFile::GetPath($picture) : '',
            'MODEL' => trim((string) ($row['PROPERTY_MODEL_VALUE'] ?? '')),
            'PRICE' => (int) ($row['PROPERTY_PRICE_VALUE'] ?? 0),
            'DISCOUNT' => max(0, (int) ($row['PROPERTY_DISCOUNT_VALUE'] ?? 0)),
            'CURRENCY' => $this->currency((int) ($row['PROPERTY_CURRENCY_ENUM_ID'] ?? 0)),
            'SECTION_ID' => $sectionId,
            'SECTION_CODE' => $this->sectionCode($sectionId),
            'SECTION_NAME' => $this->sectionName($sectionId),
            'URL' => '/shop/' . rawurlencode((string) $row['CODE']) . '/',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function order(string $sort): array
    {
        if ($sort === 'new') {
            return ['ID' => 'DESC'];
        }
        if ($sort === 'az') {
            return ['NAME' => 'ASC'];
        }
        if ($sort === 'za') {
            return ['NAME' => 'DESC'];
        }

        return ['SORT' => 'ASC', 'ID' => 'ASC'];
    }

    private function sectionId(int $iblockId, string $code): int
    {
        if ($code === '') {
            return 0;
        }
        $row = \CIBlockSection::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $code,
            'ACTIVE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['ID'])->Fetch();

        return is_array($row) ? (int) $row['ID'] : 0;
    }

    private function sectionCode(int $sectionId): string
    {
        $section = $this->section($sectionId);

        return $section['CODE'] ?? '';
    }

    private function sectionName(int $sectionId): string
    {
        $section = $this->section($sectionId);

        return $section['NAME'] ?? '';
    }

    /**
     * @return array{CODE: string, NAME: string}|null
     */
    private function section(int $sectionId): ?array
    {
        static $cache = [];
        if ($sectionId < 1) {
            return null;
        }
        if (isset($cache[$sectionId])) {
            return $cache[$sectionId];
        }
        $row = \CIBlockSection::GetList([], [
            'ID' => $sectionId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['CODE', 'NAME'])->Fetch();
        if (!is_array($row)) {
            return null;
        }
        $cache[$sectionId] = ['CODE' => (string) $row['CODE'], 'NAME' => (string) $row['NAME']];

        return $cache[$sectionId];
    }

    private function iblockId(string $code): int
    {
        if (!Loader::includeModule('iblock')) {
            return 0;
        }
        $found = \CIBlock::GetList([], [
            'TYPE' => ShopIblockInstaller::TYPE_ID,
            'CODE' => $code,
            'ACTIVE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();

        return is_array($found) ? (int) $found['ID'] : 0;
    }
}
