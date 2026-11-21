<?php

namespace Belveb;

use Belveb\Canteen\MenuEvents;
use Belveb\Canteen\Workbook;
use RuntimeException;

/**
 * Writes the client workbook and one menu for today when that day is empty.
 */
final class CanteenCatalogSeeder
{
    public static function templatePath(): string
    {
        return dirname(__DIR__, 3) . '/templates/belvebcorp/files/canteen/menu-template.xlsx';
    }

    /**
     * @return array{message: string, created: int}
     */
    public function seed(): array
    {
        $install = (new CanteenIblockInstaller())->install();
        $path = self::templatePath();
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create the template directory');
        }
        Workbook::save($path, self::sheets());

        $iblockId = (int) $install['id'];
        $today = (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Minsk')))->format('d.m.Y');
        $from = $today . ' 00:00:00';
        $to = $today . ' 23:59:59';
        $existing = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            '>=DATE_ACTIVE_FROM' => $from,
            '<=DATE_ACTIVE_FROM' => $to,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();
        if (is_array($existing)) {
            $elementId = (int) $existing['ID'];
            if (!$this->hasDishes($iblockId, $elementId)) {
                $this->replaceSource($elementId, $iblockId, $path);
                MenuEvents::apply($elementId, $iblockId);

                return ['message' => 'Шаблон обновлён, меню на сегодня заполнено из файла', 'created' => 0];
            }

            return ['message' => 'Шаблон обновлён, меню на сегодня уже есть', 'created' => 0];
        }

        $file = \CFile::MakeFileArray($path);
        if (!is_array($file)) {
            throw new RuntimeException('Cannot read the menu template');
        }
        $file['name'] = 'menu-template.xlsx';
        $element = new \CIBlockElement();
        $id = $element->Add([
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'NAME' => 'Меню ' . $today,
            'DATE_ACTIVE_FROM' => $from,
            'PROPERTY_VALUES' => ['SOURCE' => $file],
        ]);
        if (!$id) {
            throw new RuntimeException('Menu element was not created. ' . $element->LAST_ERROR);
        }
        MenuEvents::apply((int) $id, $iblockId);

        return ['message' => 'Шаблон и меню на сегодня созданы', 'created' => 1];
    }

    private function hasDishes(int $iblockId, int $elementId): bool
    {
        foreach (['BREAKFAST_DISHES', 'LUNCH_DISHES', 'ALLDAY_DISHES'] as $code) {
            $row = \CIBlockElement::GetProperty($iblockId, $elementId, [], ['CODE' => $code])->Fetch();
            $value = is_array($row) ? ($row['VALUE'] ?? '') : '';
            $name = is_array($value) ? (string) ($value['name'] ?? '') : (string) $value;
            if (trim($name) !== '') {
                return true;
            }
        }

        return false;
    }

    private function replaceSource(int $elementId, int $iblockId, string $path): void
    {
        $file = \CFile::MakeFileArray($path);
        if (!is_array($file)) {
            throw new RuntimeException('Cannot read the menu template');
        }
        $file['name'] = 'menu-template.xlsx';
        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, ['SOURCE' => $file]);
    }

    /**
     * @return array<string, list<list<string>>>
     */
    private static function sheets(): array
    {
        $sheet = static function (string $from, string $to, array $rows): array {
            return array_merge(
                [
                    ['Начало', 'Конец'],
                    [$from, $to],
                    ['Категория', 'Название', 'Состав', 'Вес', 'Цена'],
                ],
                $rows
            );
        };

        return [
            'Завтрак' => $sheet('08:30', '11:00', [
                ['Каши', 'Каша овсяная с ягодами', 'Овсяные хлопья, ягоды, молоко', '250 гр', '4.50'],
                ['Каши', 'Сырники со сметаной', 'Творог, яйцо, мука, сметана', '250 гр', '3.50'],
                ['Выпечка', 'Омлет с зеленью', 'Яйцо, молоко, зелень', '250 гр', '2.50'],
                ['Напитки', 'Компот из сухофруктов', 'Сухофрукты, сахар', '200 мл', '2.50'],
                ['Напитки', 'Морс клюквенный', 'Клюква, вода, сахар', '200 мл', '3.50'],
                ['Напитки', 'Чай чёрный', 'Чай, вода', '200 мл', '1.50'],
            ]),
            'Обед' => $sheet('12:00', '15:00', [
                ['Каши', 'Каша овсяная', 'Овсяные хлопья, молоко, сливочное масло', '250 гр', '4.50'],
                ['Каши', 'Гречневая каша с грибами', 'Гречка, шампиньоны, лук', '200 гр', '5.00'],
                ['Салаты', 'Салат из свежих овощей', 'Огурцы, томаты, зелень, оливковое масло', '150 гр', '3.20'],
            ]),
            'Весь день' => $sheet('08:30', '17:00', [
                ['Напитки', 'Клюквенный морс', 'Клюква, вода, сахар', '250 мл', '1.50'],
                ['Выпечка', 'Круассан', 'Слоёное тесто, лосось, сливочный сыр, огурец', '70 гр', '2.40'],
                ['Выпечка', 'Сырники со сметаной', 'Творог, яйца, мука, сахар, сметана', '250 гр', '4.90'],
                ['Напитки', 'Кофе американо', 'Эспрессо, горячая вода', '200 гр', '2.00'],
            ]),
        ];
    }
}
