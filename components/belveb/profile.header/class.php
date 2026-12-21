<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Absence\AbsenceException;
use Belveb\Auth\AuthConsentCookie;
use Belveb\Auth\ConsentSync;
use Belveb\Auth\Consents;
use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
use Belveb\User\MobPhones;
use Belveb\User\MobPhonesDisplay;
use Belveb\User\ConsentWithdrawalService;
use Belveb\User\ProfileConsent;
use Belveb\User\ProfileEmail;
use Belveb\User\ProfileInnerPhone;
use Belveb\User\ProfileOffice;
use Belveb\User\ProfileMobPhones;
use Belveb\User\ProfileWorkPhones;
use Belveb\User\WorkPhones;
use Belveb\User\ProfilePage;
use Belveb\User\VisibilityAgreements;
use Belveb\Absence\AbsenceService;
use Belveb\Absence\Badge;
use Belveb\Profile\CoverException;
use Belveb\Profile\CoverService;
use Belveb\Profile\ImageException;
use Belveb\Profile\ImageUpload;
use Belveb\JobInstruction;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\Response\File;
use Bitrix\Main\Engine\UrlManager;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UserTable;

Loc::loadMessages(__FILE__);

class ProfileHeaderComponent extends CBitrixComponent implements Controllerable, Errorable
{
    /**
     * @var list<string>
     */
    private const COVER_FIELDS = [
        'UF_COVER_THEME',
        'UF_COVER_FILE',
        'UF_COVER_DIM',
    ];

    /**
     * @var list<string>
     */
    private const FIELDS = [
        'ID',
        'NAME',
        'LAST_NAME',
        'SECOND_NAME',
        'EMAIL',
        'WORK_POSITION',
        'WORK_PHONE',
        'PERSONAL_MOBILE',
        'PERSONAL_PHONE',
        'WORK_DEPARTMENT',
        'PERSONAL_PHOTO',
        'UF_TABEL_NUM',
        'UF_INNER_PHONE',
        'UF_ADDRESS',
        'UF_BOSS_ID',
        'UF_JOB_INSTRUCTION',
        'UF_COVER_THEME',
        'UF_COVER_FILE',
        'UF_COVER_DIM',
        'PERSONAL_BIRTHDAY',
    ];

    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function configureActions(): array
    {
        $default = [
            'prefilters' => [
                new ActionFilter\Authentication(),
                new ActionFilter\HttpMethod([
                    ActionFilter\HttpMethod::METHOD_GET,
                    ActionFilter\HttpMethod::METHOD_POST,
                ]),
                new ActionFilter\Csrf(),
            ],
        ];
        $securePost = [
            'prefilters' => [
                new Authentication(),
                new Csrf(),
            ],
        ];

        $actions = [
            'instructionDownload' => [
                'prefilters' => [
                    new Csrf(),
                    new Authentication(),
                ],
            ],
            'revokeConsent' => $securePost,
        ];
        foreach (['save', 'saveCover', 'list', 'create', 'update', 'delete', 'markReturned'] as $name) {
            $actions[$name] = $default;
        }

        return $actions;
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
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        $arParams['SUBJECT_USER_ID'] = ProfilePage::parseUserId($arParams['SUBJECT_USER_ID'] ?? 0);

        return $arParams;
    }

    /**
     * @return list<string>
     */
    protected function listKeysSignedParameters(): array
    {
        return ['SUBJECT_USER_ID'];
    }

    /**
     * Stores work and mobile phones, inner extension, and profile photo for the current user.
     * Any other posted field is ignored.
     *
     * @return array{
     *     PHONE: string,
     *     PHONE_HREF: string,
     *     MOBILE: string,
     *     MOBILE_HREF: string,
     *     MOB_PHONES: list<string>,
     *     MOB_PHONES_HREFS: list<string>,
     *     INNER_PHONE: string,
     *     EMAIL: string,
     *     ADDRESS: string,
     *     PHOTO: string,
     *     CONSENTS: array<string, mixed>,
     *     COLLEAGUE_HINTS: array{avatar: bool, phone: bool},
     * }|null
     */
    public function saveAction(): ?array
    {
        if ($this->isColleagueView()) {
            $this->fail('forbidden');

            return null;
        }

        $userId = $this->userId();
        if ($userId < 1) {
            $this->fail('forbidden');

            return null;
        }

        $rawPhone = $this->request['phone'] ?? '';
        $rawMobile = $this->request['mobile'] ?? '';
        if (!is_string($rawPhone) || !is_string($rawMobile)) {
            $this->fail('phone');

            return null;
        }

        $row = $this->user($userId, false);
        if ($row === null) {
            $this->fail('forbidden');

            return null;
        }

        $phone = $this->phoneField($rawPhone, $this->text($row['WORK_PHONE'] ?? ''));
        $mobile = $this->phoneField($rawMobile, $this->text($row['PERSONAL_MOBILE'] ?? ''));
        if ($phone === null || $mobile === null) {
            $this->fail('phone');

            return null;
        }

        $storedMobile = $this->text($row['PERSONAL_MOBILE'] ?? '');
        $storedWorkPhone = $this->text($row['WORK_PHONE'] ?? '');
        $postedAgreementIds = $this->postedConsentAgreementIds();
        $mobileAllowed = ProfileConsent::allowsRoleEdit(
            $userId,
            VisibilityAgreements::ROLE_PHONE,
            $postedAgreementIds,
        );
        $photoAllowed = ProfileConsent::allowsRoleEdit(
            $userId,
            VisibilityAgreements::ROLE_PHOTO,
            $postedAgreementIds,
        );
        $revokeRoles = $postedAgreementIds !== null
            ? ProfileConsent::rolesRevokedByChoice($userId, $postedAgreementIds)
            : [];

        $fields = [
            'WORK_PHONE' => $phone,
            'PERSONAL_MOBILE' => $mobile,
        ];

        $post = $this->request->getPostList()->toArray();
        if (array_key_exists('innerPhone', $post)) {
            $rawInner = $post['innerPhone'];
            if (!is_string($rawInner)) {
                $this->fail('inner_phone');

                return null;
            }
            $storedInner = $this->text($row['UF_INNER_PHONE'] ?? '');
            $inner = ProfileInnerPhone::fromRequest($rawInner, $storedInner);
            if ($inner === null) {
                $this->fail('inner_phone');

                return null;
            }
            $fields['UF_INNER_PHONE'] = ProfileInnerPhone::bitrixFieldValue($inner);
        }
        if (array_key_exists('email', $post)) {
            $rawEmail = $post['email'];
            if (!is_string($rawEmail)) {
                $this->fail('email');

                return null;
            }
            $storedEmail = $this->text($row['EMAIL'] ?? '');
            $email = ProfileEmail::fromRequest($rawEmail, $storedEmail);
            if ($email === null) {
                $this->fail('email');

                return null;
            }
            if (ProfileEmail::changed($email, $storedEmail)) {
                if (ProfileEmail::isTakenByOther($email, $userId)) {
                    $this->fail('email_duplicate');

                    return null;
                }
                $fields['EMAIL'] = $email;
            }
        }
        if (array_key_exists('office', $post)) {
            $rawOffice = $post['office'];
            if (!is_string($rawOffice)) {
                $this->fail('office');

                return null;
            }
            $storedOffice = $this->text($row['UF_ADDRESS'] ?? '');
            $office = ProfileOffice::fromRequest($rawOffice, $storedOffice);
            if ($office === null) {
                $this->fail('office');

                return null;
            }
            if (ProfileOffice::changed($office, $storedOffice)) {
                $fields['UF_ADDRESS'] = ProfileOffice::bitrixFieldValue($office);
            }
        }
        $mobPhonesPosted = false;
        $storedMobPhones = [];
        $mobPhones = [];
        $parsedMobPhones = null;
        if ($this->mobPhonesStorageReady()) {
            $postedExtras = ProfileMobPhones::postedExtrasFromPost($post);
            $mobPhonesPosted = $postedExtras['posted'];
            $storedMobPhones = MobPhones::list($row[MobPhones::FIELD] ?? null);
            $mobPhones = $storedMobPhones;
            if ($mobPhonesPosted) {
                if ($postedExtras['invalid']) {
                    $this->fail('phone');

                    return null;
                }
                $rawMobPhones = $postedExtras['raw'] ?? [];
                $parsed = ProfileMobPhones::fromRequest(
                    $rawMobPhones,
                    $storedMobPhones,
                    $mobile,
                    $this->phoneField(...)
                );
                if ($parsed->error === ProfileMobPhones::ERROR_LIMIT) {
                    $this->fail('mob_limit');

                    return null;
                }
                if ($parsed->error === ProfileMobPhones::ERROR_INVALID || $parsed->phones === null) {
                    $this->fail('phone');

                    return null;
                }
                $mobPhones = $parsed->phones;
                $parsedMobPhones = $parsed->phones;
            } elseif ($mobile !== $storedMobile) {
                $mobPhones = ProfileMobPhones::withoutPrimary($storedMobPhones, $mobile);
            }
            if (ProfileConsent::mobileChanged(
                $mobile,
                $storedMobile,
                $mobPhonesPosted,
                $storedMobPhones,
                $parsedMobPhones,
            )) {
                $fields[MobPhones::FIELD] = ProfileMobPhones::bitrixFieldValue($mobPhones);
            }
        }
        $workPhonesPosted = false;
        $storedWorkPhones = [];
        $workPhones = [];
        $parsedWorkPhones = null;
        if ($this->workPhonesStorageReady()) {
            $postedWorkExtras = ProfileWorkPhones::postedExtrasFromPost($post);
            $workPhonesPosted = $postedWorkExtras['posted'];
            $storedWorkPhones = WorkPhones::list($row[WorkPhones::FIELD] ?? null);
            $workPhones = $storedWorkPhones;
            if ($workPhonesPosted) {
                if ($postedWorkExtras['invalid']) {
                    $this->fail('phone');

                    return null;
                }
                $rawWorkPhones = $postedWorkExtras['raw'] ?? [];
                $parsed = ProfileWorkPhones::fromRequest(
                    $rawWorkPhones,
                    $storedWorkPhones,
                    $phone,
                    $this->phoneField(...)
                );
                if ($parsed->error === ProfileWorkPhones::ERROR_LIMIT) {
                    $this->fail('work_limit');

                    return null;
                }
                if ($parsed->error === ProfileWorkPhones::ERROR_INVALID || $parsed->phones === null) {
                    $this->fail('phone');

                    return null;
                }
                $workPhones = $parsed->phones;
                $parsedWorkPhones = $parsed->phones;
            } elseif ($phone !== $storedWorkPhone) {
                $workPhones = ProfileWorkPhones::withoutPrimary($storedWorkPhones, $phone);
            }
            if (ProfileConsent::workExtrasChanged(
                $phone,
                $storedWorkPhone,
                $workPhonesPosted,
                $storedWorkPhones,
                $parsedWorkPhones,
            )) {
                $fields[WorkPhones::FIELD] = ProfileWorkPhones::bitrixFieldValue($workPhones);
            }
        }
        if (!$mobileAllowed) {
            $fields['PERSONAL_MOBILE'] = $storedMobile;
            if ($this->mobPhonesStorageReady()) {
                $fields[MobPhones::FIELD] = ProfileMobPhones::bitrixFieldValue($storedMobPhones);
            }
        }
        $oldPhoto = (int) ($row['PERSONAL_PHOTO'] ?? 0);
        $upload = $this->request->getFile('photo');
        $hasUpload = is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $removePhoto = (string) ($this->request['removePhoto'] ?? '') === 'Y';
        if (!$photoAllowed && ($hasUpload || ($removePhoto && $oldPhoto > 0))) {
            $this->fail('consent_data');

            return null;
        }
        if (
            $hasUpload
            && in_array(VisibilityAgreements::ROLE_PHOTO, $revokeRoles, true)
        ) {
            $this->fail('consent_data');

            return null;
        }
        if ($hasUpload) {
            $photo = $this->photoUpload($upload, $oldPhoto);
            if ($photo === null) {
                return null;
            }
            $fields['PERSONAL_PHOTO'] = $photo;
        } elseif ($removePhoto && $oldPhoto > 0) {
            $fields['PERSONAL_PHOTO'] = [
                'del' => 'Y',
                'old_file' => $oldPhoto,
                'MODULE_ID' => 'main',
            ];
        }

        global $USER;
        if (!is_object($USER) || $USER->Update($userId, $fields) !== true) {
            $this->fail('save');

            return null;
        }

        if (!$this->syncConsents($userId)) {
            return null;
        }

        $purgeRow = $this->user($userId, false) ?? $row;
        if ($revokeRoles !== []) {
            ConsentWithdrawalService::applyEffectsForRoles($userId, $revokeRoles, $purgeRow);
        }

        $fresh = $this->user($userId, false);
        if ($fresh === null) {
            $this->fail('save');

            return null;
        }

        return $this->cardAfterConsentChange($userId, $fresh);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function revokeConsentAction(string $role = ''): ?array
    {
        if ($this->isColleagueView()) {
            $this->fail('forbidden');

            return null;
        }
        $userId = $this->userId();
        if ($userId < 1) {
            $this->fail('forbidden');

            return null;
        }
        $role = trim($role);
        if (!in_array($role, VisibilityAgreements::ROLES, true)) {
            $this->fail('consent');

            return null;
        }
        $outcome = ConsentWithdrawalService::revoke($userId, $role, '/profile/');
        if (!$outcome->isSuccess()) {
            $this->fail('consent');

            return null;
        }
        AuthConsentCookie::syncFromLogin(
            array_values(array_filter(
                ConsentSync::acceptedIds($userId),
                static fn (int $id): bool => $id > 0
            )),
            Consents::ids()
        );
        $fresh = $this->user($userId, false);
        if ($fresh === null) {
            $this->fail('save');

            return null;
        }

        return array_merge($this->cardAfterConsentChange($userId, $fresh), [
            'PHOTO_DELETION_QUEUED' => $outcome->photoDeletionQueued,
        ]);
    }

    /**
     * Stores the current user's cover. A guest and any other user id are refused.
     *
     * @return array{theme: string, kind: string, css: string, url: string, dim: int, isDefault: bool}|null
     */
    public function saveCoverAction(string $theme = '', string $dim = '', string $reset = 'N'): ?array
    {
        if ($this->isColleagueView()) {
            $this->fail('forbidden');

            return null;
        }

        $userId = $this->userId();
        if ($userId < 1) {
            $this->fail('forbidden');

            return null;
        }
        if ($dim !== '' && preg_match('/^\d+$/', $dim) !== 1) {
            $this->coverFail('BELVEB_PROFILE_ERROR_COVER_DIM');

            return null;
        }

        $upload = $this->request->getFile('file');
        $file = is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            ? $upload
            : null;

        try {
            return CoverService::save($userId, $theme, (int) $dim, $file, $reset === 'Y');
        } catch (CoverException $exception) {
            $message = $exception->getMessage();
            $this->errors->setError(new Error($message !== '' ? $message : (string) Loc::getMessage('BELVEB_PROFILE_ERROR_COVER'), 'cover'));

            return null;
        } catch (ImageException $exception) {
            $this->coverFail(match ($exception->reason) {
                'size' => 'BELVEB_PROFILE_ERROR_COVER_SIZE',
                'small' => 'BELVEB_PROFILE_ERROR_COVER_SMALL',
                'huge' => 'BELVEB_PROFILE_ERROR_COVER_HUGE',
                default => 'BELVEB_PROFILE_ERROR_COVER_TYPE',
            });

            return null;
        }
    }

    /**
     * Own absences, newest start date first. Today is the site date.
     *
     * @return array{items: list<array<string, mixed>>, today: string}|null
     */
    public function listAction(): ?array
    {
        return $this->absence(static fn (int $userId): array => AbsenceService::listFor($userId));
    }

    /**
     * Manual absence for the current user. Source is always self; only sick, trip and training are allowed.
     *
     * @return array<string, mixed>|null
     */
    public function createAction(
        string $start = '',
        string $end = '',
        string $open = 'N',
        string $num = '',
        string $type = 'sick',
    ): ?array {
        return $this->absence(fn (int $userId): array => AbsenceService::create(
            $userId,
            $type,
            $start,
            $end,
            $this->flag($open),
            $num,
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function updateAction(
        int $id = 0,
        string $start = '',
        string $end = '',
        string $open = 'N',
        string $num = '',
        string $type = '',
    ): ?array {
        return $this->absence(fn (int $userId): array => AbsenceService::update(
            $userId,
            $id,
            $type,
            $start,
            $end,
            $this->flag($open),
            $num,
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function deleteAction(int $id = 0): ?array
    {
        return $this->absence(static fn (int $userId): array => AbsenceService::delete($userId, $id));
    }

    /**
     * The owner closes their own manual absence (sick, trip, training), or drops one that has not started.
     *
     * @return array<string, mixed>|null
     */
    public function markReturnedAction(int $id = 0): ?array
    {
        return $this->absence(static fn (int $userId): array => AbsenceService::markReturned($userId, $id));
    }

    /**
     * Read-only PDF for the subject user's linked job instruction (colleague or own profile).
     */
    public function instructionDownloadAction(): ?File
    {
        $viewerId = $this->userId();
        $subjectId = $this->subjectUserId();
        if ($viewerId < 1 || !$this->canViewSubjectProfile($subjectId)) {
            $this->fail('forbidden');

            return null;
        }

        $row = $this->user($subjectId, $subjectId !== $viewerId);
        if ($row === null) {
            $this->fail('forbidden');

            return null;
        }

        $file = JobInstruction::filePayload($row['UF_JOB_INSTRUCTION'] ?? null);
        if ($file === null) {
            $this->fail('forbidden');

            return null;
        }

        $response = new File($file['path'], $file['name'], $file['type']);
        $response->addHeader('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    public function executeComponent(): void
    {
        $viewerId = $this->userId();
        $subjectId = $this->subjectUserId();
        $card = $this->card();
        $card['CAN_EDIT'] = $viewerId > 0 && $subjectId === $viewerId;
        $card['USER_ID'] = $viewerId;
        $card['SUBJECT_USER_ID'] = $subjectId;
        $card['PROFILE_URL'] = ProfilePage::url($subjectId);
        $card['IS_COLLEAGUE_VIEW'] = $this->isColleagueView();
        $card['COMPONENT'] = $this->getName();
        $card['SIGNED_PARAMETERS'] = $this->getSignedParameters();
        $card['SAVE_URL'] = (string) UrlManager::getInstance()->createByBitrixComponent($this, 'save');
        $card['COVER_URL'] = (string) UrlManager::getInstance()->createByBitrixComponent($this, 'saveCover');
        $card['COVER_THEMES'] = CoverService::themesForClient();
        $card['MOB_PHONES_READY'] = $this->mobPhonesStorageReady();
        $card['WORK_PHONES_READY'] = $this->workPhonesStorageReady();
        $card = ProfilePage::prepareColleagueInstructionCard($card);
        if (
            !empty($card['IS_COLLEAGUE_VIEW'])
            && is_array($card['INSTRUCTION'] ?? null)
            && !empty($card['INSTRUCTION']['HAS_FILE'])
        ) {
            $card['INSTRUCTION_DOWNLOAD_URL'] = (string) UrlManager::getInstance()
                ->createByBitrixComponent($this, 'instructionDownload');
        }
        $this->arResult = $card;
        $this->includeComponentTemplate();
    }

    private function canViewSubjectProfile(int $subjectId): bool
    {
        $viewerId = $this->userId();
        if ($viewerId < 1 || $subjectId < 1) {
            return false;
        }
        if ($subjectId === $viewerId) {
            return true;
        }

        return ProfilePage::isVisibleEmployee($subjectId);
    }

    /**
     * @return array<string, mixed>
     */
    private function card(): array
    {
        $card = $this->blank();
        $viewerId = $this->userId();
        $subjectId = $this->subjectUserId();
        $colleagueView = $this->isColleagueView();
        $row = $this->user($subjectId, $colleagueView);
        if ($row === null) {
            return $card;
        }

        $visibility = $colleagueView
            ? ColleagueVisibility::viewer()
            : ColleagueVisibility::viewer($subjectId);
        $card = $this->person($row, $visibility, $colleagueView);
        $bossId = $this->userIdValue($row['UF_BOSS_ID'] ?? 0);
        $boss = ($bossId > 0 && $bossId !== $subjectId) ? $this->user($bossId, true) : null;
        $card['MANAGER'] = $boss === null ? null : $this->manager($boss, $visibility);
        if ($colleagueView) {
            $see = $visibility->colleaguesSee($subjectId);
            $card = ProfilePage::sanitizeColleagueCard($card, $see);
        } else {
            $card['CONSENTS'] = $this->consentsPayload($subjectId);
            $card['COLLEAGUE_HINTS'] = $this->colleagueHints($subjectId);
        }

        return $card;
    }

    private function isColleagueView(): bool
    {
        $viewerId = $this->userId();
        $subjectId = $this->subjectUserId();

        return $viewerId > 0 && $subjectId > 0 && $subjectId !== $viewerId;
    }

    private function subjectUserId(): int
    {
        $fromParam = ProfilePage::parseUserId($this->arParams['SUBJECT_USER_ID'] ?? 0);
        if ($fromParam > 0) {
            return $fromParam;
        }

        return $this->userId();
    }

    /**
     * @return array<string, mixed>
     */
    private function blank(): array
    {
        return [
            'NAME' => '',
            'POSITION' => '',
            'TABEL' => '',
            'PHOTO' => '',
            'AVATAR' => Avatar::view(['ID' => 0], 130),
            'EMAIL' => '',
            'PHONE' => '',
            'PHONE_HREF' => '',
            'MOBILE' => '',
            'MOBILE_HREF' => '',
            'MOB_PHONES' => [],
            'MOB_PHONES_HREFS' => [],
            'WORK_PHONES' => [],
            'WORK_PHONES_HREFS' => [],
            'INNER_PHONE' => '',
            'DEPARTMENT' => '',
            'ADDRESS' => '',
            'DUTIES_EMPTY' => true,
            'INSTRUCTION_MISSING' => false,
            'INSTRUCTION' => null,
            'MANAGER' => null,
            'BIRTHDAY' => '',
            'COVER' => CoverService::fallback(),
            'CONSENTS' => [
                'items' => [],
                'codes' => [],
                'checked' => [],
                'revoked' => [],
            ],
            'COLLEAGUE_HINTS' => [
                'avatar' => false,
                'phone' => false,
            ],
            'ABSENCE' => null,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function person(array $row, ?ColleagueVisibility $visibility = null, bool $colleagueView = false): array
    {
        $visibility ??= ColleagueVisibility::viewer();
        $userId = (int) ($row['ID'] ?? 0);
        $phone = $this->text($row['WORK_PHONE'] ?? '');
        $mobile = $this->text($row['PERSONAL_MOBILE'] ?? '');
        if ($colleagueView) {
            $phones = $visibility->phones(
                $userId,
                $phone,
                $mobile,
                $this->text($row['PERSONAL_PHONE'] ?? '')
            );
            $phone = $phones['work'];
            $mobile = $phones['mobile'];
        } elseif (!$visibility->canSeeMobile($userId)) {
            $mobile = '';
        } elseif ($mobile === '') {
            $mobile = $this->text($row['PERSONAL_PHONE'] ?? '');
        }
        $mobileVisible = $visibility->canSeeMobile($userId);
        $instruction = $this->instruction($row['UF_JOB_INSTRUCTION'] ?? null);
        $item = $instruction['item'];
        $workExtras = $colleagueView
            ? ['WORK_PHONES' => [], 'WORK_PHONES_HREFS' => []]
            : $this->workPhonesCardExtras($phone, $row[WorkPhones::FIELD] ?? null);

        return [
            'NAME' => $this->fullName($row),
            'POSITION' => $this->text($row['WORK_POSITION'] ?? ''),
            'TABEL' => $this->text($row['UF_TABEL_NUM'] ?? ''),
            'PHOTO' => $visibility->canSeeAvatar($userId) ? $this->photo($row['PERSONAL_PHOTO'] ?? 0) : '',
            'AVATAR' => Avatar::view($row, 130, $visibility),
            'EMAIL' => $this->text($row['EMAIL'] ?? ''),
            'PHONE' => $phone,
            'PHONE_STORED' => $colleagueView ? '' : $this->text($row['WORK_PHONE'] ?? ''),
            'PHONE_HREF' => $this->phoneHref($phone),
            'WORK_PHONES_STORED' => $colleagueView
                ? []
                : WorkPhones::list($row[WorkPhones::FIELD] ?? null),
            ...$workExtras,
            'MOBILE' => $mobile,
            'MOBILE_STORED' => $colleagueView ? '' : $this->text($row['PERSONAL_MOBILE'] ?? ''),
            'MOB_PHONES_STORED' => $colleagueView
                ? []
                : MobPhones::list($row[MobPhones::FIELD] ?? null),
            'MOBILE_HREF' => MobPhonesDisplay::telHref($mobile),
            ...MobPhonesDisplay::profileCardExtras(
                $mobile,
                $row[MobPhones::FIELD] ?? null,
                $mobileVisible,
                $phone,
            ),
            'BIRTHDAY' => $colleagueView
                ? ''
                : $visibility->birthdayLabel($row['PERSONAL_BIRTHDAY'] ?? null, $userId),
            'INNER_PHONE' => $this->text($row['UF_INNER_PHONE'] ?? ''),
            'DEPARTMENT' => $this->text($row['WORK_DEPARTMENT'] ?? ''),
            'ADDRESS' => $this->text($row['UF_ADDRESS'] ?? ''),
            'DUTIES_EMPTY' => $item === null || ($item['TEXT'] === '' && $item['HTML'] === ''),
            'INSTRUCTION_MISSING' => $instruction['missing'],
            'INSTRUCTION' => $item,
            'MANAGER' => null,
            'COVER' => CoverService::read($row),
            'ABSENCE' => Badge::forUser($userId),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function manager(array $row, ColleagueVisibility $visibility): array
    {
        $id = (int) ($row['ID'] ?? 0);
        $phones = $visibility->phones(
            $id,
            $this->text($row['WORK_PHONE'] ?? ''),
            $this->text($row['PERSONAL_MOBILE'] ?? ''),
            $this->text($row['PERSONAL_PHONE'] ?? '')
        );
        $phone = $phones['work'] !== '' ? $phones['work'] : $phones['mobile'];

        return [
            'ID' => $id,
            'NAME' => $this->fullName($row),
            'POSITION' => $this->text($row['WORK_POSITION'] ?? ''),
            'PHOTO' => $visibility->canSeeAvatar($id) ? $this->photo($row['PERSONAL_PHOTO'] ?? 0) : '',
            'AVATAR' => Avatar::view($row, 60, $visibility),
            'EMAIL' => $this->text($row['EMAIL'] ?? ''),
            'PHONE' => $phone,
            'PHONE_HREF' => $this->phoneHref($phone),
            'PROFILE_URL' => ProfilePage::url($id),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function user(int $id, bool $activeOnly): ?array
    {
        if ($id < 1) {
            return null;
        }

        $filter = ['=ID' => $id];
        if ($activeOnly) {
            $filter['=ACTIVE'] = 'Y';
        }

        $select = array_values(array_unique(array_merge(self::FIELDS, Avatar::select())));
        if (!CoverService::storageReady()) {
            $select = array_values(array_diff($select, self::COVER_FIELDS));
        }
        if (!$this->mobPhonesStorageReady()) {
            $select = array_values(array_diff($select, [MobPhones::FIELD]));
        } else {
            $select[] = MobPhones::FIELD;
        }
        if (!$this->workPhonesStorageReady()) {
            $select = array_values(array_diff($select, [WorkPhones::FIELD]));
        } else {
            $select[] = WorkPhones::FIELD;
        }
        $select = array_values(array_unique($select));

        $row = UserTable::getList([
            'filter' => $filter,
            'select' => $select,
            'limit' => 1,
        ])->fetch();

        if (!is_array($row)) {
            return null;
        }

        return $this->hydrateExtraPhones($row);
    }

    /**
     * UserTable may return an incomplete multiple UF value; UF manager is authoritative.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateExtraPhones(array $row): array
    {
        $userId = (int) ($row['ID'] ?? 0);
        if ($userId < 1) {
            return $row;
        }
        if ($this->mobPhonesStorageReady()) {
            $row[MobPhones::FIELD] = MobPhones::valuesForUser($userId);
        }
        if ($this->workPhonesStorageReady()) {
            $row[WorkPhones::FIELD] = WorkPhones::valuesForUser($userId);
        }

        return $row;
    }

    private function userId(): int
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return 0;
        }

        return (int) $USER->GetID();
    }

    /**
     * Empty string clears the phone. Null means the value is not a full +375 number.
     * A stored value that is not a +375 number is kept when the post matches it.
     */
    private function phoneField(string $raw, string $stored): ?string
    {
        $phone = $this->normalizePhone($raw);
        if ($phone !== null) {
            return $phone;
        }
        if (trim($raw) === $stored) {
            return $stored;
        }

        return null;
    }

    /**
     * Empty string clears the phone. Null means the value is not a full +375 number.
     */
    private function normalizePhone(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '375')) {
            $digits = substr($digits, 3);
        }
        if (strlen($digits) !== 9) {
            return null;
        }

        return sprintf(
            '+375 (%s) %s-%s-%s',
            substr($digits, 0, 2),
            substr($digits, 2, 3),
            substr($digits, 5, 2),
            substr($digits, 7, 2)
        );
    }

    /**
     * @param array<string, mixed> $file
     * @return array<string, mixed>|null
     */
    private function photoUpload(array $file, int $oldId): ?array
    {
        try {
            $prepared = ImageUpload::prepare($file);
        } catch (ImageException) {
            $this->fail('photo');

            return null;
        }
        if ($oldId > 0) {
            $prepared['old_file'] = $oldId;
        }

        return $prepared;
    }

    private function coverFail(string $key): void
    {
        $message = (string) Loc::getMessage($key);
        $this->errors->setError(new Error($message !== '' ? $message : $key, 'cover'));
    }

    private function flag(string $value, bool $default = false): bool
    {
        $value = strtolower(trim($value));
        if ($value === '') {
            return $default;
        }

        return in_array($value, ['1', 'y', 'true', 'yes'], true);
    }

    /**
     * @param callable(int): array<string, mixed> $call
     * @return array<string, mixed>|null
     */
    private function absence(callable $call): ?array
    {
        if ($this->isColleagueView()) {
            $this->fail('forbidden');

            return null;
        }

        $userId = $this->userId();
        if ($userId < 1) {
            $this->fail('forbidden');

            return null;
        }

        try {
            return $call($userId);
        } catch (AbsenceException $exception) {
            $message = $exception->getMessage();
            $this->errors->setError(new Error($message !== '' ? $message : (string) Loc::getMessage('BELVEB_PROFILE_ERROR_ABSENCE'), 'absence'));

            return null;
        }
    }

    private function mobPhonesStorageReady(): bool
    {
        return MobPhones::storageReady();
    }

    private function workPhonesStorageReady(): bool
    {
        return WorkPhones::storageReady();
    }

    /**
     * @return array{WORK_PHONES: list<string>, WORK_PHONES_HREFS: list<string>}
     */
    private function workPhonesCardExtras(string $primaryWork, mixed $extrasRaw): array
    {
        if (!$this->workPhonesStorageReady() && !is_array($extrasRaw)) {
            return ['WORK_PHONES' => [], 'WORK_PHONES_HREFS' => []];
        }
        $phones = ProfileWorkPhones::withoutPrimary(WorkPhones::list($extrasRaw), $primaryWork);
        $hrefs = [];
        foreach ($phones as $one) {
            $hrefs[] = MobPhonesDisplay::telHref($one);
        }

        return ['WORK_PHONES' => $phones, 'WORK_PHONES_HREFS' => $hrefs];
    }

    private function fail(string $code): void
    {
        $key = match ($code) {
            'phone' => 'BELVEB_PROFILE_ERROR_PHONE',
            'inner_phone' => 'BELVEB_PROFILE_ERROR_INNER_PHONE',
            'office' => 'BELVEB_PROFILE_ERROR_OFFICE',
            'email' => 'BELVEB_PROFILE_ERROR_EMAIL',
            'email_duplicate' => 'BELVEB_PROFILE_ERROR_EMAIL_DUPLICATE',
            'mob_limit' => 'BELVEB_PROFILE_ERROR_MOB_PHONES_LIMIT',
            'work_limit' => 'BELVEB_PROFILE_ERROR_WORK_PHONES_LIMIT',
            'photo' => 'BELVEB_PROFILE_ERROR_PHOTO',
            'consent' => 'BELVEB_PROFILE_ERROR_CONSENT',
            'consent_data' => 'BELVEB_PROFILE_ERROR_CONSENT_DATA',
            'forbidden' => 'BELVEB_PROFILE_ERROR_FORBIDDEN',
            default => 'BELVEB_PROFILE_ERROR_SAVE',
        };
        $message = (string) Loc::getMessage($key);
        $this->errors->setError(new Error($message !== '' ? $message : $key, $code));
    }

    /**
     * @param array<string, mixed> $row
     */
    private function fullName(array $row): string
    {
        $parts = [];
        foreach (['LAST_NAME', 'NAME', 'SECOND_NAME'] as $key) {
            $part = trim((string) ($row[$key] ?? ''));
            if ($part !== '') {
                $parts[] = $part;
            }
        }

        return implode(' ', $parts);
    }

    private function text(mixed $value): string
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        return trim((string) $value);
    }

    private function userIdValue(mixed $value): int
    {
        return (int) $this->text($value);
    }

    /**
     * UF_JOB_INSTRUCTION stores an element id of the job-instructions iblock.
     *
     * @return array{missing: bool, item: array{NAME: string, TEXT: string, HTML: string, VERSION: string, APPROVED: string, APPROVED_BY: string, ACKNOWLEDGED: string, FILE: string, META: string}|null}
     */
    private function instruction(mixed $link): array
    {
        return JobInstruction::resolve($link);
    }

    private function photo(mixed $fileId): string
    {
        $id = (int) $fileId;
        if ($id < 1) {
            return '';
        }

        $resized = \CFile::ResizeImageGet(
            $id,
            ['width' => 260, 'height' => 260],
            BX_RESIZE_IMAGE_EXACT
        );
        if (!is_array($resized)) {
            return '';
        }

        $src = (string) ($resized['src'] ?? '');
        if ($src === '' || str_contains($src, '..')) {
            return '';
        }

        return $src;
    }

    private function phoneHref(string $phone): string
    {
        return MobPhonesDisplay::telHref($phone);
    }

    /**
     * @return list<int|string>|null null when consents block was not posted
     */
    private function postedConsentAgreementIds(): ?array
    {
        $values = $this->request->getPostList()->toArray();
        $posted = array_key_exists('agreementIds', $values)
            || (string) ($values['agreementIdsPosted'] ?? '') === 'Y';
        if (!$posted) {
            return null;
        }
        $ids = $values['agreementIds'] ?? [];

        return is_array($ids) ? $ids : null;
    }

    private function syncConsents(int $userId): bool
    {
        // POST only: a query flag on the save URL must not clear agreements.
        $values = $this->request->getPostList()->toArray();
        $posted = array_key_exists('agreementIds', $values)
            || (string) ($values['agreementIdsPosted'] ?? '') === 'Y';
        if (!$posted) {
            return true;
        }
        $ids = $values['agreementIds'] ?? [];
        if (!is_array($ids)) {
            $this->fail('consent');

            return false;
        }
        if (!ConsentSync::apply($userId, $ids, '/profile/', true)) {
            $this->fail('consent');

            return false;
        }
        AuthConsentCookie::syncFromLogin(array_values($ids), Consents::ids());

        return true;
    }

    /**
     * @return array{items: list<array<string, mixed>>, codes: array<string, int>, checked: list<int>}
     */
    private function consentsPayload(int $userId): array
    {
        $items = Consents::profileRows();
        $codes = [];
        foreach ($items as $row) {
            $role = (string) ($row['role'] ?? '');
            $id = (int) ($row['id'] ?? 0);
            if ($role !== '' && $id > 0) {
                $codes[$role] = $id;
            }
        }
        $revoked = [];
        foreach (ConsentSync::revokedAgreementIds($userId) as $agreementId) {
            $revoked[$agreementId] = true;
        }

        return [
            'items' => $items,
            'codes' => $codes,
            'checked' => ConsentSync::acceptedIds($userId),
            'revoked' => $revoked,
        ];
    }

    /**
     * @param array<string, mixed> $fresh
     * @return array<string, mixed>
     */
    private function cardAfterConsentChange(int $userId, array $fresh): array
    {
        $visibility = ColleagueVisibility::viewer($userId);
        $person = $this->person($fresh, $visibility, false);
        $mobCard = MobPhonesDisplay::profileCardExtras(
            $person['MOBILE'],
            $fresh[MobPhones::FIELD] ?? null,
            $visibility->canSeeMobile($userId),
            $person['PHONE'],
        );
        $workCard = $this->workPhonesCardExtras($person['PHONE'], $fresh[WorkPhones::FIELD] ?? null);

        return [
            'PHONE' => $person['PHONE'],
            'PHONE_STORED' => $this->text($fresh['WORK_PHONE'] ?? ''),
            'PHONE_HREF' => $person['PHONE_HREF'],
            ...$workCard,
            'WORK_PHONES_STORED' => WorkPhones::list($fresh[WorkPhones::FIELD] ?? null),
            'MOBILE' => $person['MOBILE'],
            'MOBILE_STORED' => $this->text($fresh['PERSONAL_MOBILE'] ?? ''),
            'MOBILE_HREF' => $person['MOBILE_HREF'],
            'MOB_PHONES' => $mobCard['MOB_PHONES'],
            'MOB_PHONES_STORED' => MobPhones::list($fresh[MobPhones::FIELD] ?? null),
            'MOB_PHONES_HREFS' => $mobCard['MOB_PHONES_HREFS'],
            'INNER_PHONE' => $person['INNER_PHONE'],
            'EMAIL' => $person['EMAIL'],
            'ADDRESS' => $person['ADDRESS'],
            'PHOTO' => $person['PHOTO'],
            'BIRTHDAY' => $person['BIRTHDAY'],
            'CONSENTS' => $this->consentsPayload($userId),
            'COLLEAGUE_HINTS' => $this->colleagueHints($userId),
        ];
    }

    /**
     * @return array{avatar: bool, phone: bool}
     */
    private function colleagueHints(int $userId): array
    {
        $see = ColleagueVisibility::viewer($userId)->colleaguesSee($userId);

        return [
            'avatar' => !$see['avatar'],
            'phone' => !($see['mobile'] ?? $see['phone'] ?? false),
        ];
    }
}
