<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Birthday\Birthdays;
use Belveb\Birthday\Calendar;
use Belveb\Birthday\Card;
use Belveb\Birthday\Congratulations;
use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
use Belveb\User\ProfilePage;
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

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return;
        }

        $this->arResult = [
            'COMPONENT' => 'belveb:employees.birthdays.home',
            'SIGNED' => $this->getSignedParameters(),
            'LIST_URL' => (string) $this->arParams['LIST_URL'],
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

        $todayRows = array_slice(Birthdays::todayFor($me, $today), 0, $limit);
        if ($todayRows !== []) {
            $done = Congratulations::doneFor($me, $today, $today);

            return [
                'mode' => 'today',
                'today' => $todayIso,
                'people' => $this->cards($todayRows, $done, true, $today),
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
            'people' => $this->cards($upcoming, [], false, $today),
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, true> $done
     * @return list<array<string, mixed>>
     */
    private function cards(array $rows, array $done, bool $withState, Date $today): array
    {
        global $USER;
        $me = is_object($USER) ? (int) $USER->GetID() : 0;
        $visibility = ColleagueVisibility::viewer($me);
        $views = [];
        foreach (Avatar::viewMany($rows, 85, $visibility) as $view) {
            $views[(int) $view['id']] = $view;
        }

        $people = [];
        foreach ($rows as $row) {
            $id = (int) ($row['ID'] ?? 0);
            $card = Card::fromRow($row, $views[$id] ?? null, 85, $today);
            if ($card['id'] < 1 || $card['celebration'] === '') {
                continue;
            }
            $card['state'] = $withState && isset($done[$card['id'] . '|' . $card['celebration']]) ? 'done' : ($withState ? 'open' : '');
            $card['profileUrl'] = ProfilePage::url($id);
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
