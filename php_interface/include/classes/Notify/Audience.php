<?php

namespace Belveb\Notify;

final class Audience
{
    public const USERS = 'users';
    public const EMPLOYEES = 'employees';
    public const BOSSES = 'bosses';
    public const EMPLOYEES_BOSSES = 'employees_bosses';

    /**
     * @param list<int> $userIds
     * @param list<string> $groups
     */
    private function __construct(
        private readonly string $code,
        private readonly array $userIds = [],
        private readonly array $groups = [],
    ) {
    }

    /**
     * @param list<int> $userIds
     */
    public static function users(array $userIds): self
    {
        return new self(self::USERS, array_values($userIds));
    }

    public static function employees(): self
    {
        return new self(self::EMPLOYEES, [], ['employer']);
    }

    public static function bosses(): self
    {
        return new self(self::BOSSES, [], ['boss']);
    }

    public static function employeesAndBosses(): self
    {
        return new self(self::EMPLOYEES_BOSSES, [], ['employer', 'boss']);
    }

    /**
     * @param list<int> $userIds
     */
    public static function fromCode(string $code, array $userIds = []): self
    {
        return match ($code) {
            self::USERS => self::users($userIds),
            self::EMPLOYEES => self::employees(),
            self::BOSSES => self::bosses(),
            self::EMPLOYEES_BOSSES => self::employeesAndBosses(),
            default => throw new NotifyException('audience'),
        };
    }

    public function code(): string
    {
        return $this->code;
    }

    /**
     * @return list<int>
     */
    public function userIds(): array
    {
        return $this->userIds;
    }

    /**
     * @return list<string>
     */
    public function groups(): array
    {
        return $this->groups;
    }
}
