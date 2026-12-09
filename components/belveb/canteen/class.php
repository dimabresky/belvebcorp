<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\CanteenIblockInstaller;
use Belveb\Departments\Access;
use Bitrix\Main\Loader;

class BelvebCanteenComponent extends CBitrixComponent
{
    public function executeComponent(): void
    {
        $template = (string) $this->getTemplateName();
        $isSidebarWidget = $template === '' || $template === '.default';
        if ($isSidebarWidget && !Access::canView()) {
            return;
        }

        $this->arResult = $this->load();
        $this->includeComponentTemplate();
    }

    /**
     * @return array<string, mixed>
     */
    private function load(): array
    {
        $empty = [
            'state' => 'empty',
            'date' => $this->dateLabel($this->now()),
            'day' => $this->dayLabel($this->now()),
            'active' => 'breakfast',
            'meals' => [],
            'allday' => ['from' => '', 'to' => '', 'groups' => [], 'items' => []],
            'days' => [],
        ];
        if (!Loader::includeModule('iblock')) {
            $empty['state'] = 'error';

            return $empty;
        }
        $iblockId = CanteenIblockInstaller::id();
        if ($iblockId < 1) {
            $empty['state'] = 'error';

            return $empty;
        }

        $today = $this->now();
        $todayMenu = $this->menu($iblockId, $today, true);
        $tomorrowMenu = $this->menu($iblockId, $today->modify('+1 day'), false);
        $days = [];
        if ($todayMenu['state'] === 'ready') {
            $days[] = ['key' => 'today', 'caption' => 'Сегодня'] + $todayMenu;
        }
        if ($tomorrowMenu['state'] === 'ready') {
            $days[] = ['key' => 'tomorrow', 'caption' => 'Завтра'] + $tomorrowMenu;
        }
        $todayMenu['days'] = $days;

        return $todayMenu;
    }

    /**
     * @return array<string, mixed>
     */
    private function menu(int $iblockId, \DateTimeImmutable $day, bool $live): array
    {
        $empty = [
            'state' => 'empty',
            'date' => $this->dateLabel($day),
            'day' => $this->dayLabel($day),
            'active' => 'breakfast',
            'meals' => [],
            'allday' => ['from' => '', 'to' => '', 'groups' => [], 'items' => []],
        ];
        $stamp = $day->format('d.m.Y');
        $element = \CIBlockElement::GetList(
            ['ID' => 'DESC'],
            [
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
                '>=DATE_ACTIVE_FROM' => $stamp . ' 00:00:00',
                '<=DATE_ACTIVE_FROM' => $stamp . ' 23:59:59',
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            ['nTopCount' => 1],
            ['ID', 'IBLOCK_ID']
        )->Fetch();
        if (!is_array($element)) {
            return $empty;
        }

        $props = [];
        $dishes = ['breakfast' => [], 'lunch' => [], 'allday' => []];
        $mealCodes = [
            'BREAKFAST_DISHES' => 'breakfast',
            'LUNCH_DISHES' => 'lunch',
            'ALLDAY_DISHES' => 'allday',
        ];
        $result = \CIBlockElement::GetProperty((int) $element['IBLOCK_ID'], (int) $element['ID'], ['ID' => 'ASC'], []);
        while ($row = $result->Fetch()) {
            $code = (string) $row['CODE'];
            if (isset($mealCodes[$code])) {
                $dish = $this->dish($row['VALUE'] ?? null);
                if ($dish !== null) {
                    $dishes[$mealCodes[$code]][] = $dish;
                }
                continue;
            }
            if (!array_key_exists($code, $props)) {
                $props[$code] = trim((string) ($row['VALUE'] ?? ''));
            }
        }
        $hasDishes = $dishes['breakfast'] !== [] || $dishes['lunch'] !== [] || $dishes['allday'] !== [];
        if (!$hasDishes) {
            if (($props['PARSE_ERROR'] ?? '') !== '') {
                $empty['state'] = 'error';
            }

            return $empty;
        }

        $now = $this->now()->format('H:i');
        $meals = [];
        foreach (['breakfast', 'lunch'] as $meal) {
            $from = $props[strtoupper($meal) . '_FROM'] ?? '';
            $to = $props[strtoupper($meal) . '_TO'] ?? '';
            $meals[$meal] = [
                'from' => $from,
                'to' => $to,
                'status' => $live ? $this->status($from, $to, $now) : 'soon',
                'groups' => $this->groups($dishes[$meal]),
            ];
        }
        $active = $this->activeMeal($meals);

        return [
            'state' => 'ready',
            'date' => $this->dateLabel($day),
            'day' => $this->dayLabel($day),
            'now' => $now,
            'active' => $active,
            'meals' => $meals,
            'allday' => [
                'from' => $props['ALLDAY_FROM'] ?? '',
                'to' => $props['ALLDAY_TO'] ?? '',
                'groups' => $this->groups($dishes['allday']),
                'items' => $dishes['allday'],
            ],
        ];
    }

    /**
     * @param list<array<string, string>> $dishes
     * @return list<array{category: string, items: list<array<string, string>>}>
     */
    private function groups(array $dishes): array
    {
        $groups = [];
        foreach ($dishes as $item) {
            $category = $item['category'] !== '' ? $item['category'] : 'Блюда';
            $groups[$category][] = $item;
        }
        $list = [];
        foreach ($groups as $category => $items) {
            $list[] = ['category' => $category, 'items' => $items];
        }

        return $list;
    }

    /**
     * @return array{category: string, name: string, composition: string, weight: string, price: string}|null
     */
    private function dish(mixed $value): ?array
    {
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : null;
        }
        if (!is_array($value)) {
            return null;
        }
        $name = trim((string) ($value['name'] ?? ''));
        if ($name === '') {
            return null;
        }
        $price = str_replace(',', '.', trim((string) ($value['price'] ?? '')));
        if ($price !== '' && preg_match('/^\d+(\.\d+)?$/', $price)) {
            $price = number_format((float) $price, 2, '.', '') . ' BYN';
        }

        return [
            'category' => trim((string) ($value['category'] ?? '')),
            'name' => $name,
            'composition' => trim((string) ($value['composition'] ?? '')),
            'weight' => trim((string) ($value['weight'] ?? '')),
            'price' => $price,
        ];
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('Europe/Minsk'));
    }

    /**
     * @param array<string, array{status: string}> $meals
     */
    private function activeMeal(array $meals): string
    {
        foreach (['now', 'soon'] as $status) {
            foreach (['breakfast', 'lunch'] as $meal) {
                if (($meals[$meal]['status'] ?? '') === $status) {
                    return $meal;
                }
            }
        }

        return 'lunch';
    }

    private function status(string $from, string $to, string $now): string
    {
        $start = $this->minutes($from);
        $end = $this->minutes($to);
        $current = $this->minutes($now);
        if ($start === null || $end === null || $current === null || $current < $start) {
            return 'soon';
        }

        return $current >= $end ? 'done' : 'now';
    }

    private function minutes(string $time): ?int
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})$/', trim($time), $match)) {
            return null;
        }
        $hour = (int) $match[1];
        $minute = (int) $match[2];
        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return $hour * 60 + $minute;
    }

    private function dateLabel(\DateTimeImmutable $day): string
    {
        $months = [
            1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля',
            5 => 'мая', 6 => 'июня', 7 => 'июля', 8 => 'августа',
            9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря',
        ];

        return (int) $day->format('j') . ' ' . $months[(int) $day->format('n')];
    }

    private function dayLabel(\DateTimeImmutable $day): string
    {
        $caption = $day->format('Y-m-d') === $this->now()->format('Y-m-d') ? 'Сегодня' : 'Завтра';

        return $caption . ', ' . $this->dateLabel($day);
    }
}
