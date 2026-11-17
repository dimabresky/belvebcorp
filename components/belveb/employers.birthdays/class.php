<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Birthday\Birthdays;
use Belveb\Birthday\Calendar;
use Belveb\Birthday\CongratException;
use Belveb\Birthday\Congratulations;
use Belveb\Birthday\Presets;
use Belveb\Birthday\Stickers;
use Belveb\User\Avatar;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;

Loc::loadMessages(__FILE__);

class EmployersBirthdaysComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function configureActions(): array
    {
        return [
            'congratulate' => [
                'prefilters' => [
                    new Authentication(),
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                ],
            ],
        ];
    }

    /**
     * @return list<Error>
     */
    public function getErrors(): array
    {
        return $this->errors->toArray();
    }

    public function getErrorByCode($code): ?Error
    {
        return $this->errors->getErrorByCode($code);
    }

    /**
     * @return list<string>
     */
    protected function listKeysSignedParameters(): array
    {
        return [];
    }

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
            $date = $celebrated->format('Y-m-d');
            $state = '';
            if ($date === $todayIso) {
                $state = isset($done[$id . '|' . $date]) ? 'done' : 'open';
            }
            $people[] = [
                'id' => $id,
                'name' => $this->fullName($row),
                'first' => trim((string) ($row['NAME'] ?? '')),
                'position' => trim((string) ($row['WORK_POSITION'] ?? '')),
                'department' => trim((string) ($row['WORK_DEPARTMENT'] ?? '')),
                'avatar' => $views[$id] ?? Avatar::unnamed($id, $this->fullName($row), 80),
                'date' => $date,
                'dateLabel' => FormatDate('j F', $celebrated->getTimestamp()),
                'state' => $state,
            ];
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
            'stickers' => Stickers::forClient(),
            'presets' => Presets::forClient(),
            'component' => 'belveb:employers.birthdays',
        ];
        $this->includeComponentTemplate();
    }

    /**
     * @return array{id: int, userId: int, state: string}|null
     */
    public function congratulateAction(int $userId = 0, string $message = '', string $sticker = '', string $preset = ''): ?array
    {
        global $USER;

        $fromId = is_object($USER) ? (int) $USER->GetID() : 0;
        try {
            $saved = Congratulations::congratulate($fromId, $userId, $message, $sticker, $preset);
        } catch (CongratException $exception) {
            $this->fail($exception->error);

            return null;
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.birthday');
            $this->fail('internal');

            return null;
        }

        return [
            'id' => $saved['id'],
            'userId' => $userId,
            'state' => 'done',
        ];
    }

    private function choice(string $name, array $allowed, string $default): string
    {
        $value = (string) ($this->request[$name] ?? '');

        return in_array($value, $allowed, true) ? $value : $default;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function fullName(array $row): string
    {
        $parts = array_filter([
            trim((string) ($row['LAST_NAME'] ?? '')),
            trim((string) ($row['NAME'] ?? '')),
            trim((string) ($row['SECOND_NAME'] ?? '')),
        ], static fn(string $part): bool => $part !== '');

        return implode(' ', $parts);
    }

    private function fail(string $code): void
    {
        $key = 'BELVEB_BIRTHDAY_ERROR_' . strtoupper($code);
        $message = (string) Loc::getMessage($key);
        if ($message === '') {
            $message = (string) Loc::getMessage('BELVEB_BIRTHDAY_ERROR_INTERNAL');
        }
        $this->errors->setError(new Error($message !== '' ? $message : $key, $code));
    }
}
