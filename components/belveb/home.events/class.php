<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Home\EventsCalendar;
use Belveb\Home\EventsSummary;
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

class HomeEventsComponent extends CBitrixComponent implements Controllerable, Errorable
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
        $url = trim((string) ($params['BIRTHDAYS_URL'] ?? ''));
        $params['BIRTHDAYS_URL'] = $url !== '' ? $url : '/employers/birthdays/';

        return $params;
    }

    public function configureActions(): array
    {
        return [
            'summary' => [
                'prefilters' => [
                    new Authentication(),
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                ],
            ],
            'month' => [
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
        return ['BIRTHDAYS_URL'];
    }

    public function executeComponent(): void
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return;
        }

        $this->loadPhrases();
        $today = new Date();
        $this->arResult = [
            'COMPONENT' => 'belveb:home.events',
            'SIGNED' => $this->getSignedParameters(),
            'BIRTHDAYS_URL' => (string) $this->arParams['BIRTHDAYS_URL'],
            'VIEW' => $this->view($this->counts()),
            'CALENDAR' => $this->calendarShell($today),
        ];
        $this->includeComponentTemplate();
    }

    /**
     * @return array{status: string, rows: list<array<string, mixed>>}|null
     */
    public function summaryAction(): ?array
    {
        $this->loadPhrases();
        $view = $this->view($this->counts());
        if ($view['status'] === 'error') {
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_HOME_EVENTS_ERROR_INTERNAL'),
                'internal'
            ));

            return null;
        }

        return $view;
    }

    /**
     * @return array{status: string, year: int, month: int, label: string, today: string, days: mixed}|null
     */
    public function monthAction($year = 0, $month = 0): ?array
    {
        $this->loadPhrases();
        $year = (int) $year;
        $month = (int) $month;
        if ($year < 1970 || $year > 2100 || $month < 1 || $month > 12) {
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_HOME_EVENTS_ERROR_INTERNAL'),
                'bad_month'
            ));

            return null;
        }

        return $this->calendar($year, $month, new Date());
    }

    /**
     * Year and today only. The month query runs when the calendar tab opens.
     *
     * @return array{status: string, year: int, month: int, label: string, today: string, days: \stdClass}
     */
    private function calendarShell(Date $today): array
    {
        return [
            'status' => 'idle',
            'year' => (int) $today->format('Y'),
            'month' => (int) $today->format('n'),
            'label' => '',
            'today' => $today->format('Y-m-d'),
            'days' => new \stdClass(),
        ];
    }

    /**
     * @return array{status: string, year: int, month: int, label: string, today: string, days: mixed}
     */
    private function calendar(int $year, int $month, Date $today): array
    {
        $empty = [
            'status' => 'error',
            'year' => $year,
            'month' => $month,
            'label' => '',
            'today' => $today->format('Y-m-d'),
            'days' => new \stdClass(),
        ];
        try {
            return ['status' => 'ready'] + EventsCalendar::month(
                $year,
                $month,
                $today,
                (string) $this->arParams['BIRTHDAYS_URL']
            );
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.home');

            return $empty;
        }
    }

    /**
     * @return array{birthdays: int, newcomers: int, vacation: int}|null
     */
    private function counts(): ?array
    {
        global $USER;

        try {
            $viewer = is_object($USER) ? (int) $USER->GetID() : 0;

            return EventsSummary::forViewer($viewer, new Date());
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.home');

            return null;
        }
    }

    /**
     * @param array{birthdays: int, newcomers: int, vacation: int}|null $summary
     * @return array{status: string, rows: list<array<string, mixed>>}
     */
    private function view(?array $summary): array
    {
        if ($summary === null) {
            return ['status' => 'error', 'rows' => []];
        }

        $template = SITE_TEMPLATE_PATH . '/images/';

        return [
            'status' => 'ready',
            'rows' => [
                [
                    'id' => 'birthdays',
                    'title' => (string) Loc::getMessage('BELVEB_HOME_EVENTS_BIRTHDAYS'),
                    'meta' => $this->plusMeta('BELVEB_HOME_EVENTS_BIRTHDAYS_META', $summary['birthdays']),
                    'href' => (string) $this->arParams['BIRTHDAYS_URL'],
                    'icon' => $template . 'icon-birthday.svg',
                    'width' => 19,
                    'height' => 19,
                ],
                [
                    'id' => 'newcomers',
                    'title' => (string) Loc::getMessage('BELVEB_HOME_EVENTS_NEWCOMERS'),
                    'meta' => $this->plusMeta('BELVEB_HOME_EVENTS_NEWCOMERS_META', $summary['newcomers']),
                    'href' => '/employers/new/',
                    'icon' => $template . 'icon-person.svg',
                    'width' => 19,
                    'height' => 19,
                ],
                [
                    'id' => 'vacation',
                    'title' => (string) Loc::getMessage('BELVEB_HOME_EVENTS_VACATION'),
                    'meta' => (string) Loc::getMessagePlural(
                        'BELVEB_HOME_EVENTS_VACATION_META',
                        $summary['vacation'],
                        ['#N#' => (string) $summary['vacation']]
                    ),
                    'href' => '/employers/absent/',
                    'icon' => $template . 'icon-palm.svg',
                    'width' => 20,
                    'height' => 20,
                ],
            ],
        ];
    }

    private function plusMeta(string $code, int $count): string
    {
        if ($count < 1) {
            return (string) Loc::getMessage($code . '_ZERO', ['#N#' => '0']);
        }

        return (string) Loc::getMessage($code, ['#N#' => (string) $count]);
    }

    private function loadPhrases(): void
    {
        Loc::loadMessages(__DIR__ . '/templates/.default/template.php');
    }
}
