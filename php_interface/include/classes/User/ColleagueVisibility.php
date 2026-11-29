<?php

namespace Belveb\User;

use Belveb\Auth\ConsentSync;
use Belveb\Auth\Consents;
use Bitrix\Main\Type\Date;

/**
 * Colleague-facing profile fields gated by Bitrix consents and the auth gate option.
 */
final class ColleagueVisibility
{
    public const CODE_AVATAR = 'SHOW_AVATAR';

    public const CODE_PHONE = 'SHOW_PHONE';

    public const CODE_BIRTHDAY = 'SHOW_BIRTHDAY';

    /** @deprecated use CODE_PHONE */
    public const CODE_WORK_PHONE = 'SHOW_WORK_PHONE';

    /** @deprecated use CODE_PHONE */
    public const CODE_MOBILE = 'SHOW_MOBILE';

    /** @var list<string> */
    public const VISIBILITY_CODES = [
        self::CODE_AVATAR,
        self::CODE_PHONE,
        self::CODE_BIRTHDAY,
    ];

    /** @var list<string> */
    public const LEGACY_PHONE_CODES = [
        self::CODE_WORK_PHONE,
        self::CODE_MOBILE,
    ];

    private int $viewerId;

    private bool $viewerAdmin;

    /** @var array<string, int> */
    private array $agreementByCode;

    /** @var array<int, bool> */
    private array $gates = [];

    /** @var array<int, array<int, bool>> */
    private array $consents = [];

    /** @var array<int, array<string, bool>> */
    private array $resolved = [];

    public static function viewer(?int $viewerId = null): self
    {
        if ($viewerId === null || $viewerId < 0) {
            global $USER;
            $viewerId = is_object($USER) && $USER->IsAuthorized() === true ? (int) $USER->GetID() : 0;
        }

        return new self($viewerId);
    }

    private function __construct(int $viewerId)
    {
        $this->viewerId = max(0, $viewerId);
        $this->viewerAdmin = self::isAdmin($this->viewerId);
        try {
            $this->agreementByCode = Consents::codeMap();
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }
            $this->agreementByCode = [];
        }
    }

    /**
     * @param list<int> $subjectIds
     */
    public function preload(array $subjectIds): void
    {
        $subjectIds = array_values(array_unique(array_filter(array_map('intval', $subjectIds), static fn (int $id): bool => $id > 0)));
        if ($subjectIds === []) {
            return;
        }
        $agreementIds = array_values($this->agreementByCode);
        $missing = [];
        foreach ($subjectIds as $subjectId) {
            if (isset($this->resolved[$subjectId])) {
                continue;
            }
            $missing[] = $subjectId;
        }
        if ($missing === []) {
            return;
        }
        try {
            $gates = ConsentSync::gateBatch($missing);
            $matrix = ConsentSync::acceptedBatch($missing, $agreementIds);
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }
            $gates = [];
            $matrix = [];
        }
        foreach ($missing as $subjectId) {
            $this->gates[$subjectId] = $gates[$subjectId] ?? false;
            $this->consents[$subjectId] = $matrix[$subjectId] ?? $this->emptyConsentMap($agreementIds);
            $this->resolved[$subjectId] = $this->buildFlags($subjectId);
        }
    }

    /**
     * @param list<int> $agreementIds
     * @return array<int, bool>
     */
    private function emptyConsentMap(array $agreementIds): array
    {
        $map = [];
        foreach ($agreementIds as $agreementId) {
            $map[(int) $agreementId] = false;
        }

        return $map;
    }

    public function canSeeAvatar(int $subjectId): bool
    {
        return $this->flag($subjectId)['avatar'];
    }

    public function canSeePhone(int $subjectId): bool
    {
        return $this->flag($subjectId)['phone'];
    }

    public function canSeeWorkPhone(int $subjectId): bool
    {
        return $this->canSeePhone($subjectId);
    }

    public function canSeeMobile(int $subjectId): bool
    {
        return $this->canSeePhone($subjectId);
    }

    public function canSeeBirthday(int $subjectId): bool
    {
        return $this->flag($subjectId)['birthday'];
    }

    public function birthdayLabel(?Date $birthday, int $subjectId): string
    {
        if (!$birthday instanceof Date || !$this->canSeeBirthday($subjectId)) {
            return '';
        }
        if ($birthday->getTimestamp() <= 0) {
            return '';
        }

        return (string) FormatDate('j F', $birthday->getTimestamp());
    }

    /**
     * @return array{work: string, mobile: string}
     */
    public function phones(int $subjectId, string $work, string $mobile, string $personalPhone = ''): array
    {
        $work = trim($work);
        $mobile = trim($mobile);
        if ($mobile === '') {
            $mobile = trim($personalPhone);
        }
        if ($this->isOwner($subjectId) || $this->viewerAdmin) {
            return ['work' => $work, 'mobile' => $mobile];
        }
        if (!$this->canSeePhone($subjectId)) {
            $work = '';
            $mobile = '';
        }
        if ($mobile === $work) {
            $mobile = '';
        }

        return ['work' => $work, 'mobile' => $mobile];
    }

    public function isOwner(int $subjectId): bool
    {
        return $this->viewerId > 0 && $this->viewerId === $subjectId;
    }

    /**
     * Visibility flags as colleagues see them, without owner or admin bypass.
     *
     * @return array{avatar: bool, phone: bool, workPhone: bool, mobile: bool, birthday: bool, gate: bool}
     */
    public function colleaguesSee(int $subjectId): array
    {
        if ($subjectId < 1) {
            return $this->emptyFlags();
        }
        if (!isset($this->gates[$subjectId]) || !isset($this->consents[$subjectId])) {
            $this->preload([$subjectId]);
        }
        $gate = $this->gates[$subjectId] ?? ConsentSync::gateOn($subjectId);
        $consents = $this->consents[$subjectId] ?? [];
        $phone = $this->accepted($consents, self::CODE_PHONE);

        return [
            'avatar' => $gate && $this->accepted($consents, self::CODE_AVATAR),
            'phone' => $phone,
            'workPhone' => $phone,
            'mobile' => $phone,
            'birthday' => $gate && $this->accepted($consents, self::CODE_BIRTHDAY),
            'gate' => $gate,
        ];
    }

    /**
     * @return array{avatar: bool, phone: bool, workPhone: bool, mobile: bool, birthday: bool, gate: bool}
     */
    private function flag(int $subjectId): array
    {
        if ($subjectId < 1) {
            return $this->emptyFlags();
        }
        if (!isset($this->resolved[$subjectId])) {
            $this->preload([$subjectId]);
        }

        return $this->resolved[$subjectId] ?? $this->emptyFlags();
    }

    /**
     * @return array{avatar: bool, phone: bool, workPhone: bool, mobile: bool, birthday: bool, gate: bool}
     */
    private function buildFlags(int $subjectId): array
    {
        if ($this->isOwner($subjectId) || $this->viewerAdmin) {
            return [
                'avatar' => true,
                'phone' => true,
                'workPhone' => true,
                'mobile' => true,
                'birthday' => true,
                'gate' => true,
            ];
        }
        $gate = $this->gates[$subjectId] ?? ConsentSync::gateOn($subjectId);
        $consents = $this->consents[$subjectId] ?? [];
        $phone = $this->accepted($consents, self::CODE_PHONE);

        return [
            'avatar' => $gate && $this->accepted($consents, self::CODE_AVATAR),
            'phone' => $phone,
            'workPhone' => $phone,
            'mobile' => $phone,
            'birthday' => $gate && $this->accepted($consents, self::CODE_BIRTHDAY),
            'gate' => $gate,
        ];
    }

    /**
     * @param array<int, bool> $consents
     */
    private function accepted(array $consents, string $code): bool
    {
        $agreementId = $this->agreementByCode[$code] ?? 0;
        if ($agreementId < 1) {
            return false;
        }

        return ($consents[$agreementId] ?? false) === true;
    }

    /**
     * @return array{avatar: bool, phone: bool, workPhone: bool, mobile: bool, birthday: bool, gate: bool}
     */
    private function emptyFlags(): array
    {
        return [
            'avatar' => false,
            'phone' => false,
            'workPhone' => false,
            'mobile' => false,
            'birthday' => false,
            'gate' => false,
        ];
    }

    private static function isAdmin(int $userId): bool
    {
        if ($userId < 1) {
            return false;
        }
        $groups = \CUser::GetUserGroup($userId);

        return in_array(1, array_map('intval', $groups), true);
    }
}