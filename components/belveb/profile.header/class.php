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
use Belveb\Absence\AbsenceService;
use Belveb\People\Search;
use Belveb\Profile\CoverException;
use Belveb\Profile\CoverService;
use Belveb\Profile\ImageException;
use Belveb\Profile\ImageUpload;
use Belveb\JobInstructionsIblockInstaller;
use Belveb\RichText;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\UrlManager;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Loader;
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
    ];

    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function configureActions(): array
    {
        return [];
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

    /**
     * Stores the work phone, mobile phone and profile photo of the current user.
     * Any other posted field is ignored.
     *
     * @return array{PHONE: string, PHONE_HREF: string, MOBILE: string, MOBILE_HREF: string, PHOTO: string}|null
     */
    public function saveAction(): ?array
    {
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

        $fields = [
            'WORK_PHONE' => $phone,
            'PERSONAL_MOBILE' => $mobile,
        ];
        $oldPhoto = (int) ($row['PERSONAL_PHOTO'] ?? 0);
        $upload = $this->request->getFile('photo');
        $hasUpload = is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hasUpload) {
            $photo = $this->photoUpload($upload, $oldPhoto);
            if ($photo === null) {
                return null;
            }
            $fields['PERSONAL_PHOTO'] = $photo;
        } elseif ((string) ($this->request['removePhoto'] ?? '') === 'Y' && $oldPhoto > 0) {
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

        $fresh = $this->user($userId, false);
        if ($fresh === null) {
            $this->fail('save');

            return null;
        }

        $person = $this->person($fresh);

        if (!$this->syncConsents($userId)) {
            return null;
        }

        return [
            'PHONE' => $person['PHONE'],
            'PHONE_HREF' => $person['PHONE_HREF'],
            'MOBILE' => $person['MOBILE'],
            'MOBILE_HREF' => $person['MOBILE_HREF'],
            'PHOTO' => $person['PHOTO'],
            'CONSENTS' => $this->consentsPayload($userId),
            'COLLEAGUE_HINTS' => $this->colleagueHints($userId),
        ];
    }

    /**
     * Stores the current user's cover. A guest and any other user id are refused.
     *
     * @return array{theme: string, kind: string, css: string, url: string, dim: int, isDefault: bool}|null
     */
    public function saveCoverAction(string $theme = '', string $dim = '', string $reset = 'N'): ?array
    {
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
     * A sick leave for the current user. Type and source from the client are ignored.
     *
     * @return array<string, mixed>|null
     */
    public function createAction(
        string $start = '',
        string $end = '',
        string $open = 'N',
        string $num = '',
        int $substitute = 0,
        string $notify = 'Y',
    ): ?array {
        return $this->absence(fn (int $userId): array => AbsenceService::create(
            $userId,
            $start,
            $end,
            $this->flag($open),
            $num,
            $substitute,
            $this->flag($notify, true),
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
        int $substitute = 0,
        string $notify = 'Y',
    ): ?array {
        return $this->absence(fn (int $userId): array => AbsenceService::update(
            $userId,
            $id,
            $start,
            $end,
            $this->flag($open),
            $num,
            $substitute,
            $this->flag($notify, true),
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
     * The owner closes their own sick leave, or drops one that has not started.
     *
     * @return array<string, mixed>|null
     */
    public function markReturnedAction(int $id = 0): ?array
    {
        return $this->absence(static fn (int $userId): array => AbsenceService::markReturned($userId, $id));
    }

    /**
     * Employees and bosses for the substitute field. An empty query returns the first 100 by surname.
     *
     * @return array{people: list<array{id: int, name: string}>}|null
     */
    public function peopleAction(string $query = ''): ?array
    {
        if ($this->userId() < 1) {
            $this->fail('forbidden');

            return null;
        }

        return ['people' => Search::find($query)];
    }

    public function executeComponent(): void
    {
        $card = $this->card();
        $card['CAN_EDIT'] = $this->userId() > 0;
        $card['USER_ID'] = $this->userId();
        $card['COMPONENT'] = $this->getName();
        $card['SIGNED_PARAMETERS'] = $this->getSignedParameters();
        $card['SAVE_URL'] = (string) UrlManager::getInstance()->createByBitrixComponent($this, 'save');
        $card['COVER_URL'] = (string) UrlManager::getInstance()->createByBitrixComponent($this, 'saveCover');
        $card['COVER_THEMES'] = CoverService::themesForClient();
        $this->arResult = $card;
        $this->includeComponentTemplate();
    }

    /**
     * @return array<string, mixed>
     */
    private function card(): array
    {
        $card = $this->blank();
        $userId = $this->userId();
        $row = $this->user($userId, false);
        if ($row === null) {
            return $card;
        }

        $visibility = ColleagueVisibility::viewer($userId);
        $card = $this->person($row, $visibility);
        $bossId = $this->userIdValue($row['UF_BOSS_ID'] ?? 0);
        $boss = ($bossId > 0 && $bossId !== $userId) ? $this->user($bossId, true) : null;
        $card['MANAGER'] = $boss === null ? null : $this->manager($boss, $visibility);
        $card['CONSENTS'] = $this->consentsPayload($userId);
        $card['COLLEAGUE_HINTS'] = $this->colleagueHints($userId);

        return $card;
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
            'INNER_PHONE' => '',
            'DEPARTMENT' => '',
            'ADDRESS' => '',
            'DUTIES_EMPTY' => true,
            'INSTRUCTION_MISSING' => false,
            'INSTRUCTION' => null,
            'MANAGER' => null,
            'COVER' => CoverService::fallback(),
            'CONSENTS' => [
                'items' => [],
                'codes' => [],
                'checked' => [],
            ],
            'COLLEAGUE_HINTS' => [
                'avatar' => false,
                'phone' => false,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function person(array $row, ?ColleagueVisibility $visibility = null): array
    {
        $visibility ??= ColleagueVisibility::viewer();
        $userId = (int) ($row['ID'] ?? 0);
        $phone = $this->text($row['WORK_PHONE'] ?? '');
        $mobile = $this->text($row['PERSONAL_MOBILE'] ?? '');
        $instruction = $this->instruction($row['UF_JOB_INSTRUCTION'] ?? null);
        $item = $instruction['item'];

        return [
            'NAME' => $this->fullName($row),
            'POSITION' => $this->text($row['WORK_POSITION'] ?? ''),
            'TABEL' => $this->text($row['UF_TABEL_NUM'] ?? ''),
            'PHOTO' => $this->photo($row['PERSONAL_PHOTO'] ?? 0),
            'AVATAR' => Avatar::view($row, 130, $visibility),
            'EMAIL' => $this->text($row['EMAIL'] ?? ''),
            'PHONE' => $phone,
            'PHONE_HREF' => $this->phoneHref($phone),
            'MOBILE' => $mobile,
            'MOBILE_HREF' => $this->phoneHref($mobile),
            'INNER_PHONE' => $this->text($row['UF_INNER_PHONE'] ?? ''),
            'DEPARTMENT' => $this->text($row['WORK_DEPARTMENT'] ?? ''),
            'ADDRESS' => $this->text($row['UF_ADDRESS'] ?? ''),
            'DUTIES_EMPTY' => $item === null || ($item['TEXT'] === '' && $item['HTML'] === ''),
            'INSTRUCTION_MISSING' => $instruction['missing'],
            'INSTRUCTION' => $item,
            'MANAGER' => null,
            'COVER' => CoverService::read($row),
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
            'NAME' => $this->fullName($row),
            'POSITION' => $this->text($row['WORK_POSITION'] ?? ''),
            'PHOTO' => $visibility->canSeeAvatar($id) ? $this->photo($row['PERSONAL_PHOTO'] ?? 0) : '',
            'AVATAR' => Avatar::view($row, 60, $visibility),
            'EMAIL' => $this->text($row['EMAIL'] ?? ''),
            'PHONE' => $phone,
            'PHONE_HREF' => $this->phoneHref($phone),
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

        $row = UserTable::getList([
            'filter' => $filter,
            'select' => $select,
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? $row : null;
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

    private function fail(string $code): void
    {
        $key = match ($code) {
            'phone' => 'BELVEB_PROFILE_ERROR_PHONE',
            'photo' => 'BELVEB_PROFILE_ERROR_PHOTO',
            'consent' => 'BELVEB_PROFILE_ERROR_CONSENT',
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
        $id = $this->instructionId($link);
        if ($id < 1) {
            return ['missing' => false, 'item' => null];
        }
        $iblockId = $this->instructionIblockId();
        if ($iblockId < 1) {
            return ['missing' => true, 'item' => null];
        }

        $result = \CIBlockElement::GetList(
            [],
            [
                'ID' => $id,
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
                'CHECK_PERMISSIONS' => 'Y',
            ],
            false,
            ['nTopCount' => 1],
            [
                'ID',
                'NAME',
                'PREVIEW_TEXT',
                'DETAIL_TEXT',
                'PROPERTY_' . JobInstructionsIblockInstaller::VERSION_CODE,
                'PROPERTY_' . JobInstructionsIblockInstaller::APPROVED_DATE_CODE,
                'PROPERTY_' . JobInstructionsIblockInstaller::APPROVED_BY_CODE,
                'PROPERTY_' . JobInstructionsIblockInstaller::ACKNOWLEDGED_DATE_CODE,
                'PROPERTY_' . JobInstructionsIblockInstaller::FILE_CODE,
            ]
        );
        $row = is_object($result) ? $result->Fetch() : false;
        if (!is_array($row)) {
            return ['missing' => true, 'item' => null];
        }

        $name = $this->text($row['NAME'] ?? '');
        $version = $this->propertyText($row, JobInstructionsIblockInstaller::VERSION_CODE);
        $approved = $this->instructionDate($this->propertyText($row, JobInstructionsIblockInstaller::APPROVED_DATE_CODE));
        $acknowledged = $this->instructionDate($this->propertyText($row, JobInstructionsIblockInstaller::ACKNOWLEDGED_DATE_CODE));

        return [
            'missing' => false,
            'item' => [
                'NAME' => $name,
                'TEXT' => $this->text($row['PREVIEW_TEXT'] ?? ''),
                'HTML' => RichText::clean((string) ($row['DETAIL_TEXT'] ?? '')),
                'VERSION' => $version,
                'APPROVED' => $approved,
                'APPROVED_BY' => $this->propertyText($row, JobInstructionsIblockInstaller::APPROVED_BY_CODE),
                'ACKNOWLEDGED' => $acknowledged,
                'FILE' => $this->instructionFile($row),
                'META' => $this->instructionMeta($name, $version, $approved),
            ],
        ];
    }

    private function instructionId(mixed $value): int
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                $id = $this->instructionId($item);
                if ($id > 0) {
                    return $id;
                }
            }

            return 0;
        }

        return max(0, (int) $this->text($value));
    }

    private function instructionIblockId(): int
    {
        if (!Loader::includeModule('iblock')) {
            return 0;
        }

        $row = IblockTable::getList([
            'filter' => [
                '=IBLOCK_TYPE_ID' => JobInstructionsIblockInstaller::TYPE_ID,
                '=CODE' => JobInstructionsIblockInstaller::IBLOCK_CODE,
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? (int) $row['ID'] : 0;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function propertyText(array $row, string $code): string
    {
        $value = $row['PROPERTY_' . $code . '_VALUE'] ?? '';
        if (is_array($value)) {
            $value = $value['TEXT'] ?? $value['VALUE'] ?? reset($value);
        }

        return trim((string) $value);
    }

    private function instructionDate(string $value): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $match) === 1) {
            return $match[3] . '.' . $match[2] . '.' . $match[1];
        }
        if (preg_match('/^(\d{2}\.\d{2}\.\d{4})/', $value, $match) === 1) {
            return $match[1];
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function instructionFile(array $row): string
    {
        $value = $row['PROPERTY_' . JobInstructionsIblockInstaller::FILE_CODE . '_VALUE'] ?? 0;
        if (is_array($value)) {
            $value = $value['ID'] ?? $value['VALUE'] ?? 0;
        }
        $id = (int) $value;
        if ($id < 1) {
            return '';
        }

        $src = (string) \CFile::GetPath($id);
        if ($src === '' || str_contains($src, '..') || preg_match('/[\r\n]/', $src) === 1) {
            return '';
        }

        return $src;
    }

    private function instructionMeta(string $name, string $version, string $approved): string
    {
        $parts = [];
        if ($name !== '') {
            $by = Loc::getMessage('BELVEB_PROFILE_INSTRUCTION_LINE_BY', ['#NAME#' => $name]);
            if (is_string($by) && $by !== '') {
                $parts[] = $by;
            }
        }

        $tail = [];
        if ($version !== '') {
            $label = Loc::getMessage('BELVEB_PROFILE_INSTRUCTION_LINE_VERSION', ['#VERSION#' => $version]);
            if (is_string($label) && $label !== '') {
                $tail[] = $label;
            }
        }
        if ($approved !== '') {
            $label = Loc::getMessage('BELVEB_PROFILE_INSTRUCTION_LINE_FROM', ['#DATE#' => $approved]);
            if (is_string($label) && $label !== '') {
                $tail[] = $label;
            }
        }
        if ($tail !== []) {
            $parts[] = implode(' ', $tail);
        }

        return implode(' · ', $parts);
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
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_contains($phone, '+') || str_starts_with($digits, '375')) {
            return 'tel:+' . $digits;
        }

        return 'tel:' . $digits;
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
        $items = Consents::rows();
        $codes = [];
        foreach ($items as $row) {
            $role = (string) ($row['role'] ?? '');
            $id = (int) ($row['id'] ?? 0);
            if ($role !== '' && $id > 0) {
                $codes[$role] = $id;
            }
        }

        return [
            'items' => $items,
            'codes' => $codes,
            'checked' => ConsentSync::acceptedIds($userId),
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
            'phone' => !$see['phone'],
        ];
    }
}
