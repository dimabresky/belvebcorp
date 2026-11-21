<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Vacancies\Applicant;
use Belveb\Vacancies\ApplicationInput;
use Belveb\Vacancies\ApplicationService;
use Belveb\Vacancies\ApplicationTable;
use Belveb\Vacancies\Files;
use Belveb\Vacancies\Iblocks;
use Belveb\Vacancies\Settings;
use Belveb\Vacancies\VacanciesException;
use Belveb\Vacancies\VacancyFilter;
use Belveb\Vacancies\VacancyReader;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class VacanciesComponent extends CBitrixComponent implements Controllerable, Errorable
{
    public const PAGE_URL = '/employers/career/';

    public const AUTH_URL = '/auth/';

    public const AUTH_FALLBACK = '/?login=yes';

    public const PROFILE_URL = '/profile/';

    private const BODY_SLACK = 1048576;

    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    /**
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        if (!is_array($arParams)) {
            $arParams = [];
        }
        $arParams['PAGE_URL'] = self::safePath((string) ($arParams['PAGE_URL'] ?? ''), self::PAGE_URL);
        $auth = self::safePath((string) ($arParams['AUTH_URL'] ?? ''), self::AUTH_URL);
        if ($auth === self::AUTH_URL && !self::authExists()) {
            $auth = self::AUTH_FALLBACK;
        }
        $arParams['AUTH_URL'] = $auth;
        $consent = trim((string) ($arParams['CONSENT_URL'] ?? ''));
        $arParams['CONSENT_URL'] = $consent === '' ? '' : self::safePath($consent, '');
        $arParams['SET_TITLE'] = ($arParams['SET_TITLE'] ?? 'Y') === 'N' ? 'N' : 'Y';

        return $arParams;
    }

    public function configureActions(): array
    {
        return [
            'list' => [
                'prefilters' => [
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                ],
                '-prefilters' => [
                    Authentication::class,
                ],
            ],
            'apply' => [
                'prefilters' => [
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                    new Authentication(),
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
        return ['PAGE_URL'];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function listAction(
        string $tab = 'central',
        string $q = '',
        string $city = '',
        int $dept = 0,
        string $sort = 'new',
        int $manager = 0,
        int $page = 1,
        int $locate = 0
    ): ?array {
        try {
            $filter = VacancyFilter::fromRequest([
                'tab' => $tab,
                'q' => $q,
                'city' => $city,
                'dept' => $dept,
                'sort' => $sort,
                'manager' => $manager,
                'page' => $page,
            ]);
            if ($locate > 0) {
                $found = VacancyReader::locateCard($filter, $locate);
                if ($found !== null) {
                    $filter = $found;
                }
            }

            return $this->payload($filter, false);
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.vacancies');
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_VACANCIES_LOAD_ERROR'),
                'vacancies_failed'
            ));

            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function applyAction(int $vacancyId, string $comment = '', string $consent = 'N'): ?array
    {
        $length = (int) $this->request->getServer()->get('CONTENT_LENGTH');
        if ($length > Files::MAX_BYTES + self::BODY_SLACK) {
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_VACANCIES_ERR_FILE_SIZE'),
                'file_size'
            ));

            return null;
        }
        try {
            $userId = (int) CurrentUser::get()->getId();
            $file = $this->request->getFile('resume');
            $resume = null;
            if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $resume = $file;
            }
            $id = ApplicationService::submit(new ApplicationInput(
                $vacancyId,
                $userId,
                $comment,
                $resume,
                $consent === 'Y'
            ));

            return [
                'id' => $id,
                'vacancyId' => $vacancyId,
                'applied' => true,
            ];
        } catch (VacanciesException $exception) {
            $this->errors->setError(new Error($exception->getMessage(), $exception->error));

            return null;
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.vacancies');
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_VACANCIES_APPLY_FAILED'),
                'apply_failed'
            ));

            return null;
        }
    }

    public function executeComponent(): void
    {
        if (($this->arParams['SET_TITLE'] ?? 'Y') === 'Y') {
            global $APPLICATION;
            $APPLICATION->SetTitle((string) Loc::getMessage('BELVEB_VACANCIES_PAGE_TITLE'));
        }
        try {
            $this->arResult['STATE'] = $this->payload(VacancyFilter::fromRequest($this->request), true);
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.vacancies');
            $this->arResult['STATE'] = $this->errorState();
        }
        $this->includeComponentTemplate();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(VacancyFilter $filter, bool $full): array
    {
        if (Iblocks::vacanciesId() === null) {
            $state = $this->emptyFrame('notConfigured');
            if ($full) {
                $state = array_merge($state, $this->frameExtras());
            }

            return $state;
        }
        $data = VacancyReader::page($filter);
        $userId = $this->userId();
        $applied = [];
        if ($userId > 0) {
            $ids = [];
            foreach ($data['items'] as $item) {
                $ids[] = (int) ($item['id'] ?? 0);
            }
            foreach (ApplicationService::appliedIds($userId, $ids) as $id) {
                $applied[$id] = true;
            }
        }
        foreach ($data['items'] as $index => $item) {
            $id = (int) ($item['id'] ?? 0);
            $data['items'][$index]['applied'] = isset($applied[$id]);
        }
        $tab = (string) ($data['filter']['tab'] ?? VacancyFilter::TAB_DEFAULT);
        $counts = $data['counts'] ?? [Iblocks::SECTION_CENTRAL => 0, Iblocks::SECTION_SERVICE => 0];
        $status = 'ready';
        if ($data['items'] === []) {
            $status = ((int) ($counts[$tab] ?? 0) === 0) ? 'emptyTab' : 'empty';
        }
        $state = [
            'filter' => $data['filter'],
            'options' => $data['options'],
            'counts' => $counts,
            'items' => $data['items'],
            'total' => $data['total'],
            'page' => $data['page'],
            'pages' => $data['pages'],
            'status' => $status,
        ];
        if ($full) {
            $state = array_merge($state, $this->frameExtras(), [
                'user' => $this->userState($userId),
            ]);
        }

        return $state;
    }

    /**
     * @return array<string, mixed>
     */
    private function frameExtras(): array
    {
        return [
            'subtitle' => Settings::subtitle(),
            'urls' => [
                'page' => (string) $this->arParams['PAGE_URL'],
                'auth' => (string) $this->arParams['AUTH_URL'],
                'consent' => (string) $this->arParams['CONSENT_URL'],
                'profile' => self::PROFILE_URL,
            ],
            'limits' => [
                'resumeExt' => Files::RESUME_EXT,
                'maxBytes' => Files::MAX_BYTES,
                'commentMax' => ApplicationTable::COMMENT_MAX,
            ],
            'signedParameters' => $this->getSignedParameters(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyFrame(string $status): array
    {
        return [
            'filter' => VacancyFilter::fromRequest([])->toQuery() + [
                'tab' => VacancyFilter::TAB_DEFAULT,
                'q' => '',
                'city' => '',
                'dept' => 0,
                'sort' => VacancyFilter::SORT_NEW,
                'manager' => 0,
                'page' => 1,
            ],
            'options' => ['cities' => [], 'departments' => []],
            'counts' => [Iblocks::SECTION_CENTRAL => 0, Iblocks::SECTION_SERVICE => 0],
            'items' => [],
            'total' => 0,
            'page' => 1,
            'pages' => 1,
            'status' => $status,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function errorState(): array
    {
        return array_merge($this->emptyFrame('error'), $this->frameExtras(), ['user' => $this->userState($this->userId())]);
    }

    /**
     * @return array{fullName: string, phone: string, profileUrl: string}|null
     */
    private function userState(int $userId): ?array
    {
        if ($userId < 1) {
            return null;
        }
        try {
            $snapshot = Applicant::snapshot($userId);
        } catch (VacanciesException) {
            return [
                'fullName' => '',
                'phone' => '',
                'profileUrl' => self::PROFILE_URL,
            ];
        }

        return [
            'fullName' => (string) ($snapshot['SNAP_FULL_NAME'] ?? ''),
            'phone' => (string) ($snapshot['SNAP_PHONE'] ?? ''),
            'profileUrl' => self::PROFILE_URL,
        ];
    }

    private function userId(): int
    {
        global $USER;
        if (!is_object($USER) || !$USER->IsAuthorized()) {
            return 0;
        }

        return (int) $USER->GetID();
    }

    private static function authExists(): bool
    {
        $root = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
        if ($root === '') {
            return false;
        }

        return is_file($root . '/auth/index.php') || is_dir($root . '/auth');
    }

    private static function safePath(string $url, string $fallback): string
    {
        $url = trim($url);
        if ($url === '' || $url[0] !== '/' || str_starts_with($url, '//')) {
            return $fallback;
        }

        return $url;
    }
}
