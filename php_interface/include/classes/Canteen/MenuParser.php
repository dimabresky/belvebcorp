<?php

namespace Belveb\Canteen;

use RuntimeException;

/**
 * Turns the canteen workbook into meal times and dish rows.
 * Each meal lives on its own sheet: time in the first two rows, dishes below.
 */
final class MenuParser
{
    public const MAX_BYTES = 1048576;

    public const MAX_ROWS = 300;

    private const SHEETS = [
        'завтрак' => 'breakfast',
        'обед' => 'lunch',
        'весь день' => 'allday',
    ];

    /**
     * @return array{
     *     times: array<string, array{from: string, to: string}>,
     *     dishes: array<string, list<array{category: string, name: string, composition: string, weight: string, price: string}>>
     * }
     */
    public static function parse(string $path): array
    {
        $size = filesize($path);
        if ($size === false || $size < 1 || $size > self::MAX_BYTES) {
            throw new RuntimeException('Файл меню пустой или больше 1 МБ');
        }

        try {
            $sheets = Workbook::read($path);
        } catch (RuntimeException) {
            throw new RuntimeException('Файл не является книгой Excel');
        }

        $times = [];
        $dishes = [];
        foreach (self::SHEETS as $title => $meal) {
            $rows = self::sheet($sheets, $title);
            $times[$meal] = self::times($rows, self::title($title));
            $dishes[$meal] = self::dishes($rows, self::title($title));
        }

        return ['times' => $times, 'dishes' => $dishes];
    }

    /**
     * @param array<string, list<list<string>>> $sheets
     * @return list<list<string>>
     */
    private static function sheet(array $sheets, string $name): array
    {
        foreach ($sheets as $title => $rows) {
            if (self::key((string) $title) === $name) {
                return $rows;
            }
        }

        throw new RuntimeException('В книге нужен лист «' . self::title($name) . '»');
    }

    /**
     * @param list<list<string>> $rows
     * @return array{from: string, to: string}
     */
    private static function times(array $rows, string $title): array
    {
        $header = self::cells($rows[0] ?? []);
        if (array_slice($header, 0, 2) !== ['начало', 'конец']) {
            throw new RuntimeException('На листе «' . $title . '» первая строка должна быть: Начало, Конец');
        }
        $from = self::clock($rows[1][0] ?? '');
        $to = self::clock($rows[1][1] ?? '');
        if ($from === '' || $to === '' || $from >= $to) {
            throw new RuntimeException('На листе «' . $title . '» укажите начало и более позднее окончание, например 08:30 и 11:00');
        }

        return ['from' => $from, 'to' => $to];
    }

    /**
     * @param list<list<string>> $rows
     * @return list<array{category: string, name: string, composition: string, weight: string, price: string}>
     */
    private static function dishes(array $rows, string $title): array
    {
        $header = self::cells($rows[2] ?? []);
        $expected = ['категория', 'название', 'состав', 'вес', 'цена'];
        if (array_slice($header, 0, 5) !== $expected) {
            throw new RuntimeException('На листе «' . $title . '» третья строка должна быть: Категория, Название, Состав, Вес, Цена');
        }

        $dishes = [];
        $data = array_slice($rows, 3, self::MAX_ROWS);
        foreach ($data as $row) {
            if (self::blank($row)) {
                continue;
            }
            $name = self::text($row[1] ?? '', 120);
            if ($name === '') {
                throw new RuntimeException('На листе «' . $title . '» у каждого блюда должно быть название');
            }
            $dishes[] = [
                'category' => self::text($row[0] ?? '', 40),
                'name' => $name,
                'composition' => self::text($row[2] ?? '', 300),
                'weight' => self::text($row[3] ?? '', 20),
                'price' => self::price($row[4] ?? ''),
            ];
        }
        if (count($rows) > self::MAX_ROWS + 3) {
            throw new RuntimeException('На листе «' . $title . '» больше 300 блюд');
        }

        return $dishes;
    }

    /**
     * @param list<string> $row
     * @return list<string>
     */
    private static function cells(array $row): array
    {
        return array_map(static fn ($cell): string => self::key((string) $cell), $row);
    }

    private static function key(string $value): string
    {
        return str_replace('ё', 'е', mb_strtolower(trim($value)));
    }

    private static function title(string $key): string
    {
        return match ($key) {
            'завтрак' => 'Завтрак',
            'обед' => 'Обед',
            default => 'Весь день',
        };
    }

    /**
     * @param list<string> $row
     */
    private static function blank(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private static function clock(string $value): string
    {
        $value = trim($value);
        if (str_starts_with($value, '=')) {
            throw new RuntimeException('В ячейках меню не должно быть формул');
        }
        if (preg_match('/^\d+(?:\.\d+)?$/', $value) === 1) {
            $number = (float) $value;
            $fraction = $number - floor($number);
            if ($number >= 0 && $number < 100000 && ($fraction > 0 || $number < 1)) {
                $minutes = (int) round($fraction * 1440);
                if ($minutes >= 1440) {
                    $minutes = 0;
                }

                return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
            }
        }
        if (!preg_match('/^(\d{1,2}):(\d{2})$/', $value, $match)) {
            return '';
        }
        $hour = (int) $match[1];
        $minute = (int) $match[2];
        if ($hour > 23 || $minute > 59) {
            return '';
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    private static function text(string $value, int $limit): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
        if (str_starts_with($value, '=')) {
            throw new RuntimeException('В ячейках меню не должно быть формул');
        }

        return mb_substr($value, 0, $limit);
    }

    private static function price(string $value): string
    {
        $value = str_replace(',', '.', trim($value));
        $value = self::text($value, 12);
        if ($value === '') {
            return '';
        }
        if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $value)) {
            throw new RuntimeException('Цена должна быть числом, например 4.50');
        }

        return number_format((float) $value, 2, '.', '');
    }
}
