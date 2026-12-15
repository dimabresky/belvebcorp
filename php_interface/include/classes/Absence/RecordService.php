<?php

namespace Belveb\Absence;

use Belveb\Awards\Employee;
use Belveb\People\Search;
use Bitrix\Main\Application;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

Loc::loadMessages(__DIR__ . '/AbsenceService.php');
Loc::loadMessages(__FILE__);

/**
 * Admin writes and the future UP import. Own sick leave in the profile stays in AbsenceService.
 */
final class RecordService
{
    /** @var list<string> */
    private const TYPES = ['sick', 'vacation', 'trip', 'training', 'other'];

    /** @var array<string, int> */
    private const LIMITS = [
        'UF_SCOPE_TEXT' => 255,
        'UF_ORDER_NUM' => 50,
        'UF_ORDER_TEXT' => 255,
        'UF_TAB_NUMBER' => 32,
        'UF_EXTERNAL_ID' => 64,
        'UF_TYPE_CODE' => 64,
        'UF_TYPE_TITLE' => 100,
    ];

    /**
     * @param array<string, mixed> $input
     */
    public static function create(int $actorId, array $input): int
    {
        return self::guard(static function () use ($actorId, $input): int {
            self::authorize($actorId);
            $fields = self::adminFields(null, $input);
            $fields['UF_SOURCE'] = Enums::id('UF_SOURCE', 'hr');
            $fields['UF_CREATED_BY'] = $actorId;
            $fields['UF_DATE_CREATE'] = new DateTime();
            $result = AbsenceTable::add($fields);
            if (!$result->isSuccess()) {
                throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SAVE'));
            }

            return (int) $result->getId();
        });
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function update(int $actorId, int $id, array $input): void
    {
        self::guard(static function () use ($actorId, $id, $input): void {
            self::authorize($actorId);
            $row = self::requireRow($id);
            self::guardSource($actorId, $row);
            $fields = self::adminFields($row, $input);
            $fields['UF_UPDATED_BY'] = $actorId;
            $fields['UF_DATE_UPDATE'] = new DateTime();
            self::write($id, $fields);
        });
    }

    public static function delete(int $actorId, int $id): void
    {
        self::guard(static function () use ($actorId, $id): void {
            self::authorize($actorId);
            $row = self::requireRow($id);
            self::guardSource($actorId, $row);
            $result = AbsenceTable::delete($id);
            if (!$result->isSuccess()) {
                throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SAVE'));
            }
        });
    }

    /**
     * Flip visibility only. A full update() would rewrite the order and the scope.
     */
    public static function setActive(int $actorId, int $id, bool $active): void
    {
        self::guard(static function () use ($actorId, $id, $active): void {
            self::authorize($actorId);
            $row = self::requireRow($id);
            self::guardSource($actorId, $row);
            self::write($id, [
                'UF_ACTIVE' => $active ? 1 : 0,
                'UF_UPDATED_BY' => $actorId,
                'UF_DATE_UPDATE' => new DateTime(),
            ]);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }
        try {
            $row = AbsenceTable::getByPrimary($id)->fetch();
        } catch (SqlQueryException) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_STORAGE'), true);
        }

        return is_array($row) ? $row : null;
    }

    /**
     * One row or a list. Unknown keys are ignored. Overlapping profile (self) rows are removed when UP wins.
     * HR rows are never touched by import.
     *
     * @param array<mixed> $rows
     * @return array{created: list<int>, updated: list<int>, skipped: list<array{key: string, reason: string}>}
     */
    public static function upsertFromUp(array $rows): array
    {
        if ($rows !== [] && !array_is_list($rows)) {
            $rows = [$rows];
        }
        $created = [];
        $updated = [];
        $skipped = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                $skipped[] = ['key' => '', 'reason' => 'row'];
                self::log('row');
                continue;
            }
            $key = '';
            try {
                $key = self::importKey($row);
                $result = self::upsertOne($row);
            } catch (AbsenceException $exception) {
                if ($exception->storage) {
                    throw $exception;
                }
                $skipped[] = ['key' => $key, 'reason' => 'save'];
                self::log($exception->getMessage());
                continue;
            }
            if ($result['action'] === 'skipped') {
                $skipped[] = ['key' => $key, 'reason' => $result['reason']];
                self::log($key . ' ' . $result['reason']);
                continue;
            }
            if ($result['action'] === 'created') {
                $created[] = $result['id'];
            } else {
                $updated[] = $result['id'];
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    private static function authorize(int $actorId): void
    {
        if (!Access::canManage($actorId)) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_DENIED'));
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function guardSource(int $actorId, array $row): void
    {
        if (Enums::xml((int) ($row['UF_SOURCE'] ?? 0)) === 'self' && !Access::isAdmin($actorId)) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SELF'));
        }
    }

    /**
     * @param array<string, mixed>|null $existing
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private static function adminFields(?array $existing, array $input): array
    {
        $userId = (int) ($input['userId'] ?? 0);
        if ($userId < 1 || !Search::isStaff($userId)) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_USER'));
        }
        $type = trim((string) ($input['type'] ?? ''));
        if (!in_array($type, self::TYPES, true)) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_TYPE'));
        }
        $from = Period::fromMixed($input['start'] ?? null);
        if ($from === null) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_START_DAY'));
        }
        $source = $existing === null ? 'hr' : Enums::xml((int) ($existing['UF_SOURCE'] ?? 0));
        $endRaw = $input['end'] ?? null;
        $to = ($endRaw === null || $endRaw === '' || $endRaw === 0) ? null : Period::fromMixed($endRaw);
        if ($to === null && $endRaw !== null && $endRaw !== '' && $endRaw !== 0) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_DATE'));
        }
        if ($source === 'hr' && $to === null) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_END_REQUIRED'));
        }
        if ($to !== null && $to->getTimestamp() < $from->getTimestamp()) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_ORDER'));
        }

        $substitute = (int) ($input['substitute'] ?? 0);
        $acting = 0;
        $scope = null;
        $scopeText = '';
        if ($substitute > 0) {
            if ($substitute === $userId || !Search::isStaff($substitute)) {
                throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SUBSTITUTE'));
            }
            $acting = self::flag($input['acting'] ?? false);
            $scopeXml = trim((string) ($input['scope'] ?? ''));
            if ($scopeXml === 'partial') {
                $scopeText = self::limited('UF_SCOPE_TEXT', (string) ($input['scopeText'] ?? ''));
                if ($scopeText === '') {
                    throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SCOPE'));
                }
                $scope = Enums::id('UF_SCOPE', 'partial');
            } elseif ($scopeXml === 'full') {
                $scope = Enums::id('UF_SCOPE', 'full');
            } elseif ($scopeXml !== '') {
                throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_TYPE'));
            }
        }

        $ignoreId = $existing === null ? 0 : (int) $existing['ID'];
        self::assertClear($userId, $ignoreId, $from, $to);

        $orderRaw = $input['orderDate'] ?? null;
        $orderDate = null;
        if ($orderRaw !== null && $orderRaw !== '' && $orderRaw !== 0) {
            $orderDate = Period::fromMixed($orderRaw);
            if ($orderDate === null) {
                throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_DATE'));
            }
        }

        $notify = array_key_exists('notify', $input)
            ? self::flag($input['notify'])
            : ($existing === null ? 0 : (int) ($existing['UF_NOTIFY'] ?? 0));
        $active = array_key_exists('active', $input)
            ? self::flag($input['active'])
            : ($existing === null ? 1 : (self::isActive($existing) ? 1 : 0));
        $tab = array_key_exists('tabNumber', $input)
            ? self::limited('UF_TAB_NUMBER', (string) $input['tabNumber'])
            : ($existing === null ? self::tabOf($userId) : (string) ($existing['UF_TAB_NUMBER'] ?? ''));

        return [
            'UF_USER_ID' => $userId,
            'UF_TYPE' => Enums::id('UF_TYPE', $type),
            'UF_DATE_FROM' => $from,
            'UF_DATE_TO' => $to,
            'UF_SUBSTITUTE' => $substitute > 0 ? $substitute : null,
            'UF_ACTING' => $acting,
            'UF_SCOPE' => $scope,
            'UF_SCOPE_TEXT' => $scopeText,
            'UF_ORDER_NUM' => self::limited('UF_ORDER_NUM', (string) ($input['orderNum'] ?? '')),
            'UF_ORDER_DATE' => $orderDate,
            'UF_ORDER_TEXT' => self::limited('UF_ORDER_TEXT', (string) ($input['orderText'] ?? '')),
            'UF_TYPE_CODE' => self::limited('UF_TYPE_CODE', (string) ($input['typeCode'] ?? '')),
            'UF_TYPE_TITLE' => self::limited('UF_TYPE_TITLE', (string) ($input['typeTitle'] ?? '')),
            'UF_TAB_NUMBER' => $tab,
            'UF_NOTIFY' => $notify === 1 ? 1 : 0,
            'UF_ACTIVE' => $active === 1 ? 1 : 0,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array{action: 'created'|'updated'|'skipped', id: int, reason: string}
     */
    private static function upsertOne(array $row): array
    {
        $key = self::importKey($row);
        if ($key === '') {
            return self::skip('key');
        }
        $userId = self::importUser($row);
        if ($userId < 1) {
            return self::skip('user');
        }
        try {
            $found = self::findUp($row);
        } catch (AbsenceException $exception) {
            if ($exception->storage) {
                throw $exception;
            }

            return self::skip('save');
        }
        if ($found === []) {
            $fields = self::importFields($row, $userId, null);
            if (isset($fields['error'])) {
                return self::skip((string) $fields['error']);
            }
            $id = self::guard(static function () use ($fields, $userId): int {
                self::dropSelfOverlaps($userId, $fields);
                $fields['UF_SOURCE'] = Enums::id('UF_SOURCE', 'up');
                $fields['UF_CREATED_BY'] = 0;
                $fields['UF_DATE_CREATE'] = new DateTime();
                $result = AbsenceTable::add($fields);
                if (!$result->isSuccess()) {
                    throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SAVE'));
                }

                return (int) $result->getId();
            });

            return ['action' => 'created', 'id' => $id, 'reason' => ''];
        }

        $primary = $found[0];
        $fields = self::importFields($row, $userId, $primary);
        if (isset($fields['error'])) {
            return self::skip((string) $fields['error']);
        }
        foreach ($found as $existing) {
            if (!self::isActive($existing)) {
                $fields['UF_ACTIVE'] = 0;
                break;
            }
        }
        $id = (int) $primary['ID'];
        $extra = [];
        foreach (array_slice($found, 1) as $existing) {
            $extra[] = (int) $existing['ID'];
        }
        self::guard(static function () use ($id, $fields, $extra, $userId): void {
            self::dropSelfOverlaps($userId, $fields);
            $fields['UF_UPDATED_BY'] = 0;
            $fields['UF_DATE_UPDATE'] = new DateTime();
            self::write($id, $fields);
            foreach ($extra as $duplicateId) {
                $result = AbsenceTable::delete($duplicateId);
                if (!$result->isSuccess()) {
                    throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SAVE'));
                }
            }
        });

        return ['action' => 'updated', 'id' => $id, 'reason' => ''];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed>|null $existing
     * @return array<string, mixed>
     */
    private static function importFields(array $row, int $userId, ?array $existing): array
    {
        $fields = ['UF_USER_ID' => $userId];
        $type = self::importType($row);
        if ($type === false) {
            return ['error' => 'type'];
        }
        if (is_int($type)) {
            $fields['UF_TYPE'] = $type;
        } elseif ($existing === null) {
            return ['error' => 'type'];
        }

        $from = self::importDate($row, 'start', 'UF_DATE_FROM');
        if ($from === false) {
            return ['error' => 'dates'];
        }
        if ($from instanceof Date) {
            $fields['UF_DATE_FROM'] = $from;
        } elseif ($existing === null) {
            return ['error' => 'dates'];
        }
        $to = self::importDate($row, 'end', 'UF_DATE_TO');
        if ($to === false) {
            return ['error' => 'dates'];
        }
        if ($to instanceof Date || $to === null && self::has($row, 'end', 'UF_DATE_TO')) {
            $fields['UF_DATE_TO'] = $to instanceof Date ? $to : null;
        }
        $start = $fields['UF_DATE_FROM'] ?? ($existing === null ? null : Period::fromMixed($existing['UF_DATE_FROM'] ?? null));
        $end = array_key_exists('UF_DATE_TO', $fields)
            ? $fields['UF_DATE_TO']
            : ($existing === null ? null : Period::fromMixed($existing['UF_DATE_TO'] ?? null));
        if ($start instanceof Date && $end instanceof Date && $end->getTimestamp() < $start->getTimestamp()) {
            return ['error' => 'dates'];
        }

        if (self::has($row, 'substitute', 'UF_SUBSTITUTE')) {
            $substitute = self::importSubstitute($row, $userId);
            if ($substitute === false) {
                return ['error' => 'substitute'];
            }
            $fields['UF_SUBSTITUTE'] = $substitute > 0 ? $substitute : null;
        }
        $substituteId = array_key_exists('UF_SUBSTITUTE', $fields)
            ? (int) $fields['UF_SUBSTITUTE']
            : (int) ($existing['UF_SUBSTITUTE'] ?? 0);
        if ($substituteId < 1) {
            $fields['UF_ACTING'] = 0;
            $fields['UF_SCOPE'] = null;
            $fields['UF_SCOPE_TEXT'] = '';
        } else {
            if (self::has($row, 'acting', 'UF_ACTING')) {
                $fields['UF_ACTING'] = self::flag(self::pick($row, 'acting', 'UF_ACTING'));
            }
            if (self::has($row, 'scope', 'UF_SCOPE')) {
                $scope = self::importScope($row);
                if ($scope === false) {
                    return ['error' => 'scope'];
                }
                $fields['UF_SCOPE'] = $scope;
            }
            if (self::has($row, 'scopeText', 'UF_SCOPE_TEXT')) {
                $fields['UF_SCOPE_TEXT'] = self::limited('UF_SCOPE_TEXT', (string) self::pick($row, 'scopeText', 'UF_SCOPE_TEXT'));
            }
            $scopeId = $fields['UF_SCOPE'] ?? ($existing['UF_SCOPE'] ?? null);
            $scopeXml = is_int($scopeId) || (is_string($scopeId) && $scopeId !== '') ? Enums::xml((int) $scopeId) : '';
            $scopeText = (string) ($fields['UF_SCOPE_TEXT'] ?? ($existing['UF_SCOPE_TEXT'] ?? ''));
            if ($scopeXml === 'partial' && trim($scopeText) === '') {
                return ['error' => 'scope'];
            }
        }

        foreach ([
            'orderNum' => ['UF_ORDER_NUM', 'UF_ORDER_NUM'],
            'orderText' => ['UF_ORDER_TEXT', 'UF_ORDER_TEXT'],
            'typeCode' => ['UF_TYPE_CODE', 'UF_TYPE_CODE'],
            'typeTitle' => ['UF_TYPE_TITLE', 'UF_TYPE_TITLE'],
        ] as $name => $pair) {
            if (!self::has($row, $name, $pair[1])) {
                continue;
            }
            $fields[$pair[0]] = self::limited($pair[0], (string) self::pick($row, $name, $pair[1]));
        }
        if (self::has($row, 'orderDate', 'UF_ORDER_DATE')) {
            $orderDate = self::importDate($row, 'orderDate', 'UF_ORDER_DATE');
            if ($orderDate === false) {
                return ['error' => 'dates'];
            }
            $fields['UF_ORDER_DATE'] = $orderDate instanceof Date ? $orderDate : null;
        }
        if (self::has($row, 'tabNumber', 'UF_TAB_NUMBER')) {
            $fields['UF_TAB_NUMBER'] = self::limited('UF_TAB_NUMBER', (string) self::pick($row, 'tabNumber', 'UF_TAB_NUMBER'));
        } elseif ($existing === null) {
            $fields['UF_TAB_NUMBER'] = self::tabOf($userId);
        }
        $external = trim((string) (self::pick($row, 'externalId', 'UF_EXTERNAL_ID') ?? ''));
        if ($external !== '') {
            $fields['UF_EXTERNAL_ID'] = self::limited('UF_EXTERNAL_ID', $external);
        }
        if (self::has($row, 'active', 'UF_ACTIVE')) {
            $fields['UF_ACTIVE'] = self::flag(self::pick($row, 'active', 'UF_ACTIVE'));
        } elseif ($existing === null) {
            $fields['UF_ACTIVE'] = 1;
        }
        if ($existing === null && !array_key_exists('UF_NOTIFY', $fields)) {
            $fields['UF_NOTIFY'] = 0;
        }

        unset($fields['error']);

        return $fields;
    }

    /**
     * @param array<string, mixed> $row
     * @return list<array<string, mixed>>
     */
    private static function findUp(array $row): array
    {
        $source = Enums::id('UF_SOURCE', 'up');
        $external = trim((string) (self::pick($row, 'externalId', 'UF_EXTERNAL_ID') ?? ''));
        if ($external !== '') {
            return self::fetchAll([
                '=UF_SOURCE' => $source,
                '=UF_EXTERNAL_ID' => $external,
            ]);
        }
        $tab = trim((string) (self::pick($row, 'tabNumber', 'UF_TAB_NUMBER') ?? ''));
        $from = self::importDate($row, 'start', 'UF_DATE_FROM');
        if ($tab === '' || !$from instanceof Date) {
            return [];
        }
        $filter = [
            '=UF_SOURCE' => $source,
            '=UF_TAB_NUMBER' => $tab,
            '=UF_DATE_FROM' => $from,
        ];
        $typeCode = trim((string) (self::pick($row, 'typeCode', 'UF_TYPE_CODE') ?? ''));
        if ($typeCode !== '') {
            $filter['=UF_TYPE_CODE'] = $typeCode;
        } else {
            $type = self::importType($row);
            if (!is_int($type)) {
                return [];
            }
            $filter['=UF_TYPE'] = $type;
        }

        return self::fetchAll($filter);
    }

    /**
     * @param array<string, mixed> $filter
     * @return list<array<string, mixed>>
     */
    private static function fetchAll(array $filter): array
    {
        try {
            $rows = AbsenceTable::getList([
                'filter' => $filter,
                'order' => ['ID' => 'ASC'],
            ])->fetchAll();
        } catch (SqlQueryException) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_STORAGE'), true);
        }

        return array_values(array_filter($rows, 'is_array'));
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function importUser(array $row): int
    {
        $userId = (int) (self::pick($row, 'userId', 'UF_USER_ID') ?? 0);
        if ($userId > 0 && Search::isStaff($userId)) {
            return $userId;
        }
        $tab = trim((string) (self::pick($row, 'tabNumber', 'UF_TAB_NUMBER') ?? ''));

        return self::userByTab($tab);
    }

    private static function userByTab(string $tab): int
    {
        $field = Employee::tabNumberField();
        if ($field === null || $tab === '') {
            return 0;
        }
        $row = UserTable::getList([
            'filter' => ['=' . $field => $tab, '=ACTIVE' => 'Y'],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        $id = is_array($row) ? (int) $row['ID'] : 0;
        if ($id < 1 || !Search::isStaff($id)) {
            return 0;
        }

        return $id;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function importKey(array $row): string
    {
        $external = trim((string) (self::pick($row, 'externalId', 'UF_EXTERNAL_ID') ?? ''));
        if ($external !== '') {
            return $external;
        }
        $tab = trim((string) (self::pick($row, 'tabNumber', 'UF_TAB_NUMBER') ?? ''));
        $from = self::importDate($row, 'start', 'UF_DATE_FROM');
        $typeCode = trim((string) (self::pick($row, 'typeCode', 'UF_TYPE_CODE') ?? ''));
        $type = self::importType($row);
        if ($tab === '' || !$from instanceof Date || ($typeCode === '' && !is_int($type))) {
            return '';
        }

        return $tab . '|' . $from->format('Y-m-d') . '|' . ($typeCode !== '' ? $typeCode : (string) $type);
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function importType(array $row): int|false|null
    {
        if (!self::has($row, 'type', 'UF_TYPE')) {
            return null;
        }
        $value = self::pick($row, 'type', 'UF_TYPE');
        if (is_int($value) || (is_string($value) && preg_match('/^\d+$/', $value) === 1)) {
            $xml = Enums::xml((int) $value);

            return $xml === '' ? false : (int) $value;
        }
        $xml = trim((string) $value);
        if (!in_array($xml, self::TYPES, true)) {
            return false;
        }

        return Enums::id('UF_TYPE', $xml);
    }

    /**
     * null = key present but empty, false = invalid, Date = parsed, and null without the key is not used here.
     * Returns null when the key is absent only if both keys are absent — caller checks has().
     *
     * @param array<string, mixed> $row
     */
    private static function importDate(array $row, string $name, string $field): Date|false|null
    {
        if (!self::has($row, $name, $field)) {
            return null;
        }
        $value = self::pick($row, $name, $field);
        if ($value === null || $value === '' || $value === 0) {
            return null;
        }
        $date = Period::fromMixed($value);

        return $date ?? false;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function importSubstitute(array $row, int $userId): int|false
    {
        $value = self::pick($row, 'substitute', 'UF_SUBSTITUTE');
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return 0;
        }
        $id = (int) $value;
        if ($id < 1 || $id === $userId || !Search::isStaff($id)) {
            return false;
        }

        return $id;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function importScope(array $row): int|false|null
    {
        $value = self::pick($row, 'scope', 'UF_SCOPE');
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return null;
        }
        if (is_int($value) || (is_string($value) && preg_match('/^\d+$/', $value) === 1)) {
            $xml = Enums::xml((int) $value);

            return $xml === 'full' || $xml === 'partial' ? (int) $value : false;
        }
        $xml = trim((string) $value);
        if ($xml !== 'full' && $xml !== 'partial') {
            return false;
        }

        return Enums::id('UF_SCOPE', $xml);
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function has(array $row, string ...$keys): bool
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function pick(array $row, string ...$keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row)) {
                return $row[$key];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function dropSelfOverlaps(int $userId, array $fields): void
    {
        $from = Period::fromMixed($fields['UF_DATE_FROM'] ?? null);
        if ($from === null) {
            return;
        }
        $to = Period::fromMixed($fields['UF_DATE_TO'] ?? null);
        $selfSource = Enums::id('UF_SOURCE', 'self');
        try {
            $rows = AbsenceTable::getList([
                'filter' => [
                    '=UF_USER_ID' => $userId,
                    '=UF_SOURCE' => $selfSource,
                ],
                'select' => ['ID', 'UF_DATE_FROM', 'UF_DATE_TO'],
            ])->fetchAll();
        } catch (SqlQueryException) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_STORAGE'), true);
        }
        foreach ($rows as $row) {
            $otherFrom = Period::fromMixed($row['UF_DATE_FROM'] ?? null);
            if ($otherFrom === null) {
                continue;
            }
            $otherTo = Period::fromMixed($row['UF_DATE_TO'] ?? null);
            if (!Period::intersects($from, $to, $otherFrom, $otherTo)) {
                continue;
            }
            $result = AbsenceTable::delete((int) $row['ID']);
            if (!$result->isSuccess()) {
                throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SAVE'));
            }
        }
    }

    private static function assertClear(int $userId, int $ignoreId, Date $from, ?Date $to): void
    {
        try {
            $rows = AbsenceTable::getList([
                'filter' => ['=UF_USER_ID' => $userId],
                'select' => ['ID', 'UF_DATE_FROM', 'UF_DATE_TO', 'UF_TYPE', 'UF_SOURCE'],
            ])->fetchAll();
        } catch (SqlQueryException) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_STORAGE'), true);
        }
        foreach ($rows as $row) {
            if ((int) $row['ID'] === $ignoreId) {
                continue;
            }
            $otherFrom = Period::fromMixed($row['UF_DATE_FROM'] ?? null);
            if ($otherFrom === null) {
                continue;
            }
            $otherTo = Period::fromMixed($row['UF_DATE_TO'] ?? null);
            $beforeOtherEnd = $otherTo === null || $from->getTimestamp() <= $otherTo->getTimestamp();
            $otherBeforeEnd = $to === null || $otherFrom->getTimestamp() <= $to->getTimestamp();
            if (!$beforeOtherEnd || !$otherBeforeEnd) {
                continue;
            }
            $source = Enums::xml((int) ($row['UF_SOURCE'] ?? 0));
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_OVERLAP', [
                '#TYPE#' => Enums::label((int) ($row['UF_TYPE'] ?? 0)),
                '#DATES#' => $otherFrom->format('d.m.Y') . ($otherTo === null ? '' : ' — ' . $otherTo->format('d.m.Y')),
                '#HR#' => $source === 'hr' ? self::phrase('BELVEB_ABSENCE_ERR_HR') : '',
            ]));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function requireRow(int $id): array
    {
        $row = self::get($id);
        if ($row === null) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_NOT_FOUND'));
        }

        return $row;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function write(int $id, array $fields): void
    {
        $result = AbsenceTable::update($id, $fields);
        if (!$result->isSuccess()) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SAVE'));
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function isActive(array $row): bool
    {
        if (!array_key_exists('UF_ACTIVE', $row) || $row['UF_ACTIVE'] === null || $row['UF_ACTIVE'] === '') {
            return true;
        }

        return (int) $row['UF_ACTIVE'] !== 0;
    }

    private static function flag(mixed $value): int
    {
        if ($value === true || $value === 1 || $value === '1' || $value === 'Y' || $value === 'y') {
            return 1;
        }

        return 0;
    }

    private static function limited(string $field, string $value): string
    {
        $value = trim($value);
        $limit = self::LIMITS[$field] ?? 255;
        if (mb_strlen($value) > $limit) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_LENGTH'));
        }

        return $value;
    }

    private static function tabOf(int $userId): string
    {
        $field = Employee::tabNumberField();
        if ($field === null || $userId < 1) {
            return '';
        }
        $row = UserTable::getList([
            'filter' => ['=ID' => $userId],
            'select' => ['ID', $field],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? trim((string) ($row[$field] ?? '')) : '';
    }

    /**
     * @return array{action: 'skipped', id: int, reason: string}
     */
    private static function skip(string $reason): array
    {
        return ['action' => 'skipped', 'id' => 0, 'reason' => $reason];
    }

    private static function log(string $message): void
    {
        AddMessage2Log($message, 'belveb.absence');
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    private static function guard(callable $callback): mixed
    {
        $connection = Application::getConnection();
        $connection->startTransaction();
        try {
            $result = $callback();
            $connection->commitTransaction();
            Board::forget();

            return $result;
        } catch (\Throwable $exception) {
            $connection->rollbackTransaction();
            throw $exception;
        }
    }
}
