<?php

namespace Belveb\User;

use Belveb\Auth\ConsentSync;
use Bitrix\Main\Type\Date;

/**
 * Colleague-facing profile fields gated by BELVEB_VISIBILITY_AGREEMENT_*_ID (fail-closed when unset).
 */
final class ColleagueVisibility
{
  /** @deprecated use VisibilityAgreements::ROLE_PHOTO */
    public const CODE_AVATAR = 'photo';

  /** @deprecated use VisibilityAgreements::ROLE_PHONE */
    public const CODE_PHONE = 'phone';

  /** @deprecated use VisibilityAgreements::ROLE_BIRTHDAY */
    public const CODE_BIRTHDAY = 'birthday';

    /** @var list<string> */
    public const VISIBILITY_CODES = VisibilityAgreements::ROLES;

    private int $viewerId;

    private bool $viewerAdmin;

    /** @var array<string, int> */
    private array $agreementByRole;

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
            $this->agreementByRole = VisibilityAgreements::map();
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }
            $this->agreementByRole = [];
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
        $agreementIds = array_values($this->agreementByRole);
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
            $matrix = ConsentSync::acceptedBatch($missing, $agreementIds);
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }
            $matrix = [];
        }
        foreach ($missing as $subjectId) {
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
        $flags = $this->flag($subjectId);

        return $flags['workPhone'] || $flags['mobile'];
    }

    public function canSeeWorkPhone(int $subjectId): bool
    {
        return $this->flag($subjectId)['workPhone'];
    }

    public function canSeeMobile(int $subjectId): bool
    {
        return $this->flag($subjectId)['mobile'];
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
        if ($this->viewerAdmin && !$this->isOwner($subjectId)) {
            return ['work' => $work, 'mobile' => $mobile];
        }
        if (!$this->canSeeWorkPhone($subjectId)) {
            $work = '';
        }
        if (!$this->canSeeMobile($subjectId)) {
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
     * @return array{avatar: bool, phone: bool, workPhone: bool, mobile: bool, birthday: bool}
     */
    public function colleaguesSee(int $subjectId): array
    {
        if ($subjectId < 1) {
            return $this->emptyFlags();
        }
        if (!isset($this->consents[$subjectId])) {
            $this->preload([$subjectId]);
        }
        $consents = $this->consents[$subjectId] ?? [];
        $mobile = $this->accepted($consents, VisibilityAgreements::ROLE_PHONE);

        return [
            'avatar' => $this->accepted($consents, VisibilityAgreements::ROLE_PHOTO),
            'phone' => $mobile,
            'workPhone' => true,
            'mobile' => $mobile,
            'birthday' => $this->accepted($consents, VisibilityAgreements::ROLE_BIRTHDAY),
        ];
    }

    /**
     * @return array{avatar: bool, phone: bool, workPhone: bool, mobile: bool, birthday: bool}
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
     * @return array{avatar: bool, phone: bool, workPhone: bool, mobile: bool, birthday: bool}
     */
    private function buildFlags(int $subjectId): array
    {
        if ($this->viewerAdmin && !$this->isOwner($subjectId)) {
            return [
                'avatar' => true,
                'phone' => true,
                'workPhone' => true,
                'mobile' => true,
                'birthday' => true,
            ];
        }
        $consents = $this->consents[$subjectId] ?? [];
        $mobile = $this->accepted($consents, VisibilityAgreements::ROLE_PHONE);

        return [
            'avatar' => $this->accepted($consents, VisibilityAgreements::ROLE_PHOTO),
            'phone' => $mobile,
            'workPhone' => true,
            'mobile' => $mobile,
            'birthday' => $this->accepted($consents, VisibilityAgreements::ROLE_BIRTHDAY),
        ];
    }

    /**
     * @param array<int, bool> $consents
     */
    private function accepted(array $consents, string $role): bool
    {
        $agreementId = $this->agreementByRole[$role] ?? 0;
        if ($agreementId < 1) {
            return false;
        }

        return ($consents[$agreementId] ?? false) === true;
    }

    /**
     * @return array{avatar: bool, phone: bool, workPhone: bool, mobile: bool, birthday: bool}
     */
    private function emptyFlags(): array
    {
        return [
            'avatar' => false,
            'phone' => false,
            'workPhone' => true,
            'mobile' => false,
            'birthday' => false,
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