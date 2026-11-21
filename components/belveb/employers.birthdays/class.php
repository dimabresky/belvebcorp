<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Birthday\Birthdays;
use Belveb\Birthday\Calendar;
use Belveb\Birthday\Card;
use Belveb\Birthday\Congratulations;
use Belveb\User\Avatar;
use Bitrix\Main\Type\Date;

class EmployersBirthdaysComponent extends CBitrixComponent
{
    public function executeComponent(): void
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return;
        }

        $today = new Date();
        $week = Calendar::range('week', $today);
        $month = Calendar::range('month', $today);
        $from = Calendar::compare($week[0], $month[0]) <= 0 ? $week[0] : $month[0];
        $to = Calendar::compare($week[1], $month[1]) >= 0 ? $week[1] : $month[1];
        $me = (int) $USER->GetID();
        $done = Congratulations::doneFor($me, $from, $to);
        $rows = Birthdays::between($from, $to);
        $views = [];
        foreach (Avatar::viewMany($rows, 80) as $view) {
            $views[(int) $view['id']] = $view;
        }

        $todayIso = $today->format('Y-m-d');
        $people = [];
        foreach ($rows as $row) {
            $id = (int) ($row['ID'] ?? 0);
            if ($id < 1 || $id === $me) {
                continue;
            }
            $celebrated = $row['CELEBRATED'];
            if (!$celebrated instanceof Date) {
                continue;
            }
            $card = Card::fromRow($row, $views[$id] ?? null, 80);
            if ($card['date'] === '') {
                continue;
            }
            $state = '';
            if ($card['date'] === $todayIso) {
                $state = isset($done[$id . '|' . $card['date']]) ? 'done' : 'open';
            }
            $card['state'] = $state;
            $people[] = $card;
        }

        $this->arResult['APP'] = [
            'today' => $todayIso,
            'weekEnd' => $week[1]->format('Y-m-d'),
            'monthStart' => $month[0]->format('Y-m-d'),
            'monthEnd' => $month[1]->format('Y-m-d'),
            'period' => $this->choice('period', ['today', 'week', 'month'], 'today'),
            'status' => $this->choice('status', ['all', 'todo', 'done'], 'all'),
            'me' => $me,
            'people' => $people,
        ];
        $this->includeComponentTemplate();
    }

    private function choice(string $name, array $allowed, string $default): string
    {
        $value = (string) ($this->request[$name] ?? '');

        return in_array($value, $allowed, true) ? $value : $default;
    }
}
