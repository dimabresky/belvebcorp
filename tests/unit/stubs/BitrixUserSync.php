<?php
/**
 * Mocks for EmployeeSync unit tests (without Bitrix core).
 */

namespace Bitrix\Main {

class UserTable
{
    public static function getList(array $params)
    {
        return new UserTableResult($params);
    }
}

class UserTableResult
{
    private array $params;

    public function __construct(array $params)
    {
        $this->params = $params;
    }

    public function fetch(): array|false
    {
        $rows = $this->fetchAll();

        return $rows[0] ?? false;
    }

    public function fetchAll(): array
    {
        return \MockUserSync::query($this->params);
    }
}

}

namespace {

    class CUser
    {
        public string $LAST_ERROR = '';
        private array $lastUpdate = [];

        public function Add(array $fields)
        {
            return \MockUserSync::addUser($fields);
        }

        public function Update(int $id, array $fields): bool
        {
            $this->lastUpdate = ['id' => $id, 'fields' => $fields];

            return \MockUserSync::updateUser($id, $fields);
        }

        public function getLastUpdate(): array
        {
            return $this->lastUpdate;
        }
    }

    class CUserTypeEntity
    {
        public static function GetList($by = '', $filter = []): CUserTypeEntityResult
        {
            return new CUserTypeEntityResult($filter);
        }
    }

    class CUserTypeEntityResult
    {
        private array $filter;

        public function __construct(array $filter)
        {
            $this->filter = $filter;
        }

        public function Fetch(): array|false
        {
            $field = $this->filter['FIELD_NAME'] ?? '';
            if (in_array($field, ['UF_TAB_NUMBER', 'UF_DTEOUT', 'UF_UP_MANUAL_DEACTIVATED', 'UF_DEPARTMENT', 'UF_START_DATE', 'UF_TABEL_NUM'], true)) {
                return ['ID' => 1, 'FIELD_NAME' => $field];
            }

            return false;
        }
    }

    class MockUserSync
    {
        /** @var list<array<string, mixed>> */
        private static array $users = [];

        private static bool $addCalled = false;
        private static int $nextId = 5000;

        public static function reset(): void
        {
            self::$users = [];
            self::$addCalled = false;
            self::$nextId = 5000;
        }

        /**
         * @param list<array<string, mixed>> $users
         */
        public static function setUsers(array $users): void
        {
            self::$users = $users;
        }

        public static function wasAddCalled(): bool
        {
            return self::$addCalled;
        }

        public static function addUser(array $fields): int|false
        {
            self::$addCalled = true;
            $id = self::$nextId++;
            self::$users[] = array_merge($fields, ['ID' => $id, 'ACTIVE' => $fields['ACTIVE'] ?? 'Y']);

            return $id;
        }

        public static function updateUser(int $id, array $fields): bool
        {
            foreach (self::$users as &$user) {
                if ((int) ($user['ID'] ?? 0) === $id) {
                    $user = array_merge($user, $fields);

                    return true;
                }
            }

            return false;
        }

        public static function query(array $params): array
        {
            $filter = $params['filter'] ?? [];
            $select = $params['select'] ?? ['ID'];
            $limit = $params['limit'] ?? 0;

            $matched = [];
            foreach (self::$users as $user) {
                if (!self::matchesFilter($user, $filter)) {
                    continue;
                }
                $row = [];
                foreach ($select as $field) {
                    $row[$field] = $user[$field] ?? null;
                }
                $matched[] = $row;
                if ($limit === 1) {
                    break;
                }
            }

            return $matched;
        }

        private static function matchesFilter(array $user, array $filter): bool
        {
            foreach ($filter as $key => $value) {
                if (!str_starts_with($key, '=')) {
                    continue;
                }
                $field = substr($key, 1);
                if (($user[$field] ?? null) != $value) {
                    return false;
                }
            }

            return true;
        }
    }
}