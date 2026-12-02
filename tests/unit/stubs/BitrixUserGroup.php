<?php

namespace Bitrix\Main\Config {
    class Option
    {
        /** @var array<string, string> */
        private static array $values = [];

        public static function get(string $moduleId, string $name, string $default = ''): string
        {
            $key = $moduleId . '.' . $name;

            return self::$values[$key] ?? $default;
        }

        public static function set(string $moduleId, string $name, string $value): void
        {
            self::$values[$moduleId . '.' . $name] = $value;
        }

        public static function reset(): void
        {
            self::$values = [];
        }
    }
}

namespace Bitrix\Main {
    class GroupTable
    {
        public static function getList(array $params)
        {
            return new GroupTableResult();
        }
    }

    class GroupTableResult
    {
        public function fetchAll(): array
        {
            return \MockGroupTable::getGroups();
        }
    }

    class UserGroupTable
    {
        public static function getList(array $params)
        {
            return new UserGroupTableResult($params);
        }

        public static function add(array $fields): void
        {
            \MockUserGroupTable::add($fields);
        }

        public static function delete(array $primary): void
        {
            \MockUserGroupTable::delete($primary);
        }
    }

    class UserGroupTableResult
    {
        private array $params;

        public function __construct(array $params)
        {
            $this->params = $params;
        }

        public function fetchAll(): array
        {
            return \MockUserGroupTable::fetchForUser($this->params);
        }
    }
}

namespace {
    class MockGroupTable
    {
        /** @var list<array{ID: int, STRING_ID: string}> */
        private static array $groups = [
            ['ID' => 1, 'STRING_ID' => 'admin'],
            ['ID' => 2, 'STRING_ID' => 'employer'],
            ['ID' => 3, 'STRING_ID' => 'boss'],
            ['ID' => 4, 'STRING_ID' => 'editor_career'],
            ['ID' => 5, 'STRING_ID' => 'editor_absence'],
            ['ID' => 10, 'STRING_ID' => 'custom_extra'],
            ['ID' => 100, 'STRING_ID' => 'dept_manager'],
        ];

        /**
         * @return list<array{ID: int, STRING_ID: string}>
         */
        public static function getGroups(): array
        {
            return self::$groups;
        }

        public static function setGroups(array $groups): void
        {
            self::$groups = $groups;
        }
    }

    class MockUserGroupTable
    {
        /** @var array<int, list<int>> userId => groupIds */
        private static array $membership = [];

        /** @var list<array<string, mixed>> */
        private static array $added = [];

        /** @var list<array{USER_ID: int, GROUP_ID: int}> */
        private static array $deleted = [];

        public static function reset(): void
        {
            self::$membership = [];
            self::$added = [];
            self::$deleted = [];
        }

        public static function setUserGroups(int $userId, array $groupIds): void
        {
            self::$membership[$userId] = array_values(array_unique(array_map('intval', $groupIds)));
        }

        /**
         * @return list<array{GROUP_ID: int}>
         */
        public static function fetchForUser(array $params): array
        {
            $filter = $params['filter'] ?? [];
            $userId = (int) ($filter['=USER_ID'] ?? 0);
            $groups = self::$membership[$userId] ?? [];

            return array_map(static fn (int $id) => ['GROUP_ID' => $id], $groups);
        }

        public static function add(array $fields): void
        {
            $userId = (int) $fields['USER_ID'];
            $groupId = (int) $fields['GROUP_ID'];
            if (!isset(self::$membership[$userId])) {
                self::$membership[$userId] = [];
            }
            if (!in_array($groupId, self::$membership[$userId], true)) {
                self::$membership[$userId][] = $groupId;
            }
            self::$added[] = $fields;
        }

        public static function delete(array $primary): void
        {
            $userId = (int) $primary['USER_ID'];
            $groupId = (int) $primary['GROUP_ID'];
            self::$deleted[] = $primary;
            if (isset(self::$membership[$userId])) {
                self::$membership[$userId] = array_values(
                    array_filter(
                        self::$membership[$userId],
                        static fn (int $id) => $id !== $groupId
                    )
                );
            }
        }

        /**
         * @return list<int>
         */
        public static function groupsForUser(int $userId): array
        {
            return self::$membership[$userId] ?? [];
        }

        /**
         * @return list<array{USER_ID: int, GROUP_ID: int}>
         */
        public static function deleted(): array
        {
            return self::$deleted;
        }

        /**
         * @return list<array<string, mixed>>
         */
        public static function added(): array
        {
            return self::$added;
        }
    }
}