<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Birthday\Birthdays;
use Belveb\Birthday\Calendar;
use Belveb\Birthday\Card;
use Belveb\Birthday\Congratulations;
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

class EmployeesBirthdaysHomeComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function onPrepareComponentParams($params): array
    {
        if (!is_array($params)) {
            $params = [];
        }
        $limit = (int) ($params['LIMIT'] ?? 4);
        $params['LIMIT'] = $limit > 0 ? $limit : 4;
        $list = trim((string) ($params['LIST_URL'] ?? ''));
        $params['LIST_URL'] = $list !== '' ? $list : '/employers/birthdays/';
        $params['AUTH_URL'] = trim((string) ($params['AUTH_URL'] ?? ''));

        return $params;
    }

    public function configureActions(): array
    {
        return [
            'load' => [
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
        return ['LIMIT'];
    }

    public function executeComponent(): void
    {
        global $USER;

        $guest = !is_object($USER) || $USER->IsAuthorized() !== true;
        $this->arResult = [
            'GUEST' => $guest,
            'COMPONENT' => 'belveb:employees.birthdays.home',
            'SIGNED' => $guest ? '' : $this->getSignedParameters(),
            'LIST_URL' => (string) $this->arParams['LIST_URL'],
            'AUTH_URL' => (string) $this->arParams['AUTH_URL'],
        ];
        $this->includeComponentTemplate();
    }

    /**
     * @return array{mode: string, today: string, people: list<array<string, mixed>>}|null
     */
    public function loadAction(): ?array
    {
        try {
            return $this->payload();
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.birthday');
            $this->errors->setError(new Error($this->phrase('BELVEB_EMPLOYEES_HOME_ERROR_INTERNAL'), 'internal'));

            return null;
        }
    }

    /**
     * @return array{mode: string, today: string, people: list<array<string, mixed>>}
     */
    private function payload(): array
    {
        global $USER;

        $today = new Date();
        $todayIso = $today->format('Y-m-d');
        $me = is_object($USER) ? (int) $USER->GetID() : 0;
        $limit = (int) ($this->arParams['LIMIT'] ?? 4);
        if ($limit < 1) {
            $limit = 4;
        }

        $todayRows = array_values(array_filter(
            Birthdays::between($today, $today),
            static fn (array $row): bool => (int) ($row['ID'] ?? 0) !== $me
        ));
        $todayRows = array_slice(Birthdays::ordered($todayRows), 0, $limit);
        if ($todayRows !== []) {
            $done = Congratulations::doneFor($me, $today, $today);

            return [
                'mode' => 'today',
                'today' => $todayIso,
                'people' => $this->cards($todayRows, $done, true),
            ];
        }

        $upcoming = Birthdays::upcoming(Calendar::shift($today, 1), $limit, $me);
        if ($upcoming === []) {
            return [
                'mode' => 'empty',
                'today' => $todayIso,
                'people' => [],
            ];
        }

        return [
            'mode' => 'upcoming',
            'today' => $todayIso,
            'people' => $this->cards($upcoming, [], false),
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, true> $done
     * @return list<array<string, mixed>>
     */
    private function cards(array $rows, array $done, bool $withState): array
    {
        $views = [];
        foreach (Avatar::viewMany($rows, 85) as $view) {
            $views[(int) $view['id']] = $view;
        }

        $people = [];
        foreach ($rows as $row) {
            $id = (int) ($row['ID'] ?? 0);
            $card = Card::fromRow($row, $views[$id] ?? null, 85);
            if ($card['id'] < 1 || $card['date'] === '') {
                continue;
            }
            $card['state'] = $withState && isset($done[$card['id'] . '|' . $card['date']]) ? 'done' : ($withState ? 'open' : '');
            $people[] = $card;
        }

        return $people;
    }

    private function phrase(string $code): string
    {
        $message = (string) Loc::getMessage($code);

        return $message !== '' ? $message : $code;
    }
}
