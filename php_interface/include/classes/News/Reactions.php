<?php

namespace Belveb\News;

use Belveb\User\Avatar;
use Belveb\User\ColleagueVisibility;
use Belveb\NewsIblockInstaller;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Application;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Loader;
use Bitrix\Main\ORM\Fields\ExpressionField;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

/**
 * Likes and comments for news elements.
 * Popularity uses the same 14-day window as views: one view is 1 point,
 * one like is 3, one comment is 5.
 */
final class Reactions
{
    public const LIKE_WEIGHT = 3;

    public const COMMENT_WEIGHT = 5;

    public const TEXT_LIMIT = 10000;

    public static function ensureTables(): void
    {
        $connection = Application::getConnection();
        if (!$connection->isTableExists(LikeTable::getTableName())) {
            LikeTable::getEntity()->createDbTable();
        }
        if (!$connection->isTableExists(CommentTable::getTableName())) {
            CommentTable::getEntity()->createDbTable();
        }
        self::ensureUniqueLike();
    }

    /**
     * @param list<int> $ids
     * @return array<int, array{likes: int, comments: int, liked: bool}>
     */
    public static function counts(array $ids, int $userId = 0): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        $empty = [];
        foreach ($ids as $id) {
            $empty[$id] = ['likes' => 0, 'comments' => 0, 'liked' => false];
        }
        if ($ids === [] || !self::ready()) {
            return $empty;
        }

        $likes = LikeTable::query()
            ->setSelect(['ELEMENT_ID', 'CNT'])
            ->registerRuntimeField(new ExpressionField('CNT', 'COUNT(*)'))
            ->whereIn('ELEMENT_ID', $ids)
            ->setGroup(['ELEMENT_ID'])
            ->exec();
        while ($row = $likes->fetch()) {
            $id = (int) ($row['ELEMENT_ID'] ?? 0);
            if (isset($empty[$id])) {
                $empty[$id]['likes'] = (int) ($row['CNT'] ?? 0);
            }
        }

        $comments = CommentTable::query()
            ->setSelect(['ELEMENT_ID', 'CNT'])
            ->registerRuntimeField(new ExpressionField('CNT', 'COUNT(*)'))
            ->whereIn('ELEMENT_ID', $ids)
            ->setGroup(['ELEMENT_ID'])
            ->exec();
        while ($row = $comments->fetch()) {
            $id = (int) ($row['ELEMENT_ID'] ?? 0);
            if (isset($empty[$id])) {
                $empty[$id]['comments'] = (int) ($row['CNT'] ?? 0);
            }
        }

        if ($userId > 0) {
            $mine = LikeTable::getList([
                'filter' => ['=USER_ID' => $userId, '@ELEMENT_ID' => $ids],
                'select' => ['ELEMENT_ID'],
            ]);
            while ($row = $mine->fetch()) {
                $id = (int) ($row['ELEMENT_ID'] ?? 0);
                if (isset($empty[$id])) {
                    $empty[$id]['liked'] = true;
                }
            }
        }

        return $empty;
    }

    /**
     * @return array<int, int> element id => points earned inside the window
     */
    public static function windowPoints(\Bitrix\Main\Type\Date $from): array
    {
        if (!self::ready()) {
            return [];
        }
        $start = DateTime::createFromTimestamp($from->getTimestamp());
        $points = [];
        $likes = LikeTable::query()
            ->setSelect(['ELEMENT_ID', 'CNT'])
            ->registerRuntimeField(new ExpressionField('CNT', 'COUNT(*)'))
            ->where('CREATED_AT', '>=', $start)
            ->setGroup(['ELEMENT_ID'])
            ->exec();
        while ($row = $likes->fetch()) {
            $id = (int) ($row['ELEMENT_ID'] ?? 0);
            if ($id > 0) {
                $points[$id] = ($points[$id] ?? 0) + self::LIKE_WEIGHT * (int) ($row['CNT'] ?? 0);
            }
        }
        $comments = CommentTable::query()
            ->setSelect(['ELEMENT_ID', 'CNT'])
            ->registerRuntimeField(new ExpressionField('CNT', 'COUNT(*)'))
            ->where('CREATED_AT', '>=', $start)
            ->setGroup(['ELEMENT_ID'])
            ->exec();
        while ($row = $comments->fetch()) {
            $id = (int) ($row['ELEMENT_ID'] ?? 0);
            if ($id > 0) {
                $points[$id] = ($points[$id] ?? 0) + self::COMMENT_WEIGHT * (int) ($row['CNT'] ?? 0);
            }
        }

        return $points;
    }

    /**
     * @return array{liked: bool, likes: int}|null
     */
    public static function toggle(int $elementId, int $userId): ?array
    {
        if ($elementId <= 0 || $userId <= 0 || !self::elementOpen($elementId)) {
            return null;
        }
        self::ensureTables();
        $existing = LikeTable::getRow([
            'filter' => ['=ELEMENT_ID' => $elementId, '=USER_ID' => $userId],
            'select' => ['ID'],
        ]);
        if (is_array($existing)) {
            LikeTable::delete((int) $existing['ID']);
            $liked = false;
        } else {
            try {
                $add = LikeTable::add([
                    'ELEMENT_ID' => $elementId,
                    'USER_ID' => $userId,
                    'CREATED_AT' => new DateTime(),
                ]);
                if (!$add->isSuccess()) {
                    return null;
                }
            } catch (SqlQueryException $exception) {
                if (!self::duplicateLike($exception)) {
                    throw $exception;
                }
            }
            $liked = true;
        }
        $counts = self::counts([$elementId], $userId);

        return [
            'liked' => $liked,
            'likes' => (int) ($counts[$elementId]['likes'] ?? 0),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function thread(int $elementId): array
    {
        if ($elementId <= 0 || !self::ready()) {
            return [];
        }
        $rows = CommentTable::getList([
            'filter' => ['=ELEMENT_ID' => $elementId],
            'select' => ['ID', 'USER_ID', 'PARENT_ID', 'MESSAGE', 'CREATED_AT'],
            'order' => ['ID' => 'ASC'],
        ]);
        $flat = [];
        $userIds = [];
        while ($row = $rows->fetch()) {
            $flat[] = $row;
            $userIds[(int) $row['USER_ID']] = (int) $row['USER_ID'];
        }
        $users = self::users(array_values($userIds));
        $byId = [];
        foreach ($flat as $row) {
            $id = (int) $row['ID'];
            $byId[$id] = self::present($row, $users);
            $byId[$id]['replies'] = [];
        }
        $roots = [];
        foreach ($byId as $id => $item) {
            $parent = (int) $item['parentId'];
            if ($parent > 0 && isset($byId[$parent]) && (int) $byId[$parent]['parentId'] === 0) {
                $byId[$parent]['replies'][] = $item;
                continue;
            }
            $roots[] = $id;
        }
        $thread = [];
        foreach ($roots as $id) {
            $thread[] = $byId[$id];
        }

        return $thread;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function add(int $elementId, int $userId, int $parentId, string $text): ?array
    {
        if ($elementId <= 0 || $userId <= 0 || !self::elementOpen($elementId)) {
            return null;
        }
        $text = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text) ?? '');
        if ($text === '' || mb_strlen($text) > self::TEXT_LIMIT) {
            return null;
        }
        self::ensureTables();
        $parentId = self::rootParent($elementId, $parentId);
        if ($parentId < 0) {
            return null;
        }
        $now = new DateTime();
        $add = CommentTable::add([
            'ELEMENT_ID' => $elementId,
            'USER_ID' => $userId,
            'PARENT_ID' => $parentId,
            'MESSAGE' => $text,
            'CREATED_AT' => $now,
        ]);
        if (!$add->isSuccess()) {
            return null;
        }
        $users = self::users([$userId]);
        $item = self::present([
            'ID' => (int) $add->getId(),
            'USER_ID' => $userId,
            'PARENT_ID' => $parentId,
            'MESSAGE' => $text,
            'CREATED_AT' => $now,
        ], $users);
        $item['replies'] = [];
        $counts = self::counts([$elementId]);
        $item['comments'] = (int) ($counts[$elementId]['comments'] ?? 0);

        return $item;
    }

    private static function ready(): bool
    {
        $connection = Application::getConnection();
        if (!$connection->isTableExists(LikeTable::getTableName()) || !$connection->isTableExists(CommentTable::getTableName())) {
            self::ensureTables();
        }

        return Application::getConnection()->isTableExists(LikeTable::getTableName());
    }

    private static function ensureUniqueLike(): void
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $table = $helper->quote(LikeTable::getTableName());
        $found = $connection->query('SHOW INDEX FROM ' . $table . " WHERE Key_name = 'ux_belveb_news_like'")->fetch();
        if (is_array($found)) {
            return;
        }
        $connection->queryExecute(
            'CREATE UNIQUE INDEX ' . $helper->quote('ux_belveb_news_like')
            . ' ON ' . $table
            . ' (' . $helper->quote('ELEMENT_ID') . ', ' . $helper->quote('USER_ID') . ')'
        );
    }

    private static function duplicateLike(SqlQueryException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'ux_belveb_news_like')
            || str_contains($message, '1062')
            || str_contains($message, 'Duplicate');
    }

    private static function elementOpen(int $elementId): bool
    {
        if (!Loader::includeModule('iblock')) {
            return false;
        }
        $iblock = IblockTable::getRow([
            'filter' => [
                '=CODE' => NewsIblockInstaller::IBLOCK_CODE,
                '=IBLOCK_TYPE_ID' => NewsIblockInstaller::TYPE_ID,
                '=ACTIVE' => 'Y',
            ],
            'select' => ['ID'],
        ]);
        if (!is_array($iblock)) {
            return false;
        }
        $row = \CIBlockElement::GetList(
            [],
            [
                'ID' => $elementId,
                'IBLOCK_ID' => (int) $iblock['ID'],
                'ACTIVE' => 'Y',
                'ACTIVE_DATE' => 'Y',
                'CHECK_PERMISSIONS' => 'Y',
            ],
            false,
            ['nTopCount' => 1],
            ['ID']
        )->Fetch();

        return is_array($row);
    }

    private static function rootParent(int $elementId, int $parentId): int
    {
        if ($parentId <= 0) {
            return 0;
        }
        $parent = CommentTable::getRow([
            'filter' => ['=ID' => $parentId, '=ELEMENT_ID' => $elementId],
            'select' => ['ID', 'PARENT_ID'],
        ]);
        if (!is_array($parent)) {
            return -1;
        }
        $root = (int) ($parent['PARENT_ID'] ?? 0);

        return $root > 0 ? $root : (int) $parent['ID'];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, array{name: string, photo: string}> $users
     * @return array<string, mixed>
     */
    private static function present(array $row, array $users): array
    {
        $userId = (int) ($row['USER_ID'] ?? 0);
        $user = $users[$userId] ?? ['name' => '', 'photo' => ''];
        $created = $row['CREATED_AT'] ?? null;
        $stamp = $created instanceof DateTime ? $created->getTimestamp() : 0;

        return [
            'id' => (int) ($row['ID'] ?? 0),
            'parentId' => (int) ($row['PARENT_ID'] ?? 0),
            'name' => $user['name'],
            'photo' => $user['photo'],
            'date' => $stamp > 0 ? ConvertTimeStamp($stamp, 'SHORT') : '',
            'text' => (string) ($row['MESSAGE'] ?? ''),
        ];
    }

    /**
     * @param list<int> $ids
     * @return array<int, array{name: string, photo: string}>
     */
    private static function users(array $ids): array
    {
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }
        $found = [];
        $userRows = [];
        $rows = UserTable::getList([
            'filter' => ['@ID' => $ids],
            'select' => Avatar::select(),
        ]);
        while ($row = $rows->fetch()) {
            if (is_array($row)) {
                $userRows[] = $row;
            }
        }
        if ($userRows === []) {
            return [];
        }
        $visibility = ColleagueVisibility::viewer();
        $viewsById = [];
        foreach (Avatar::viewMany($userRows, 40, $visibility) as $view) {
            $viewsById[(int) ($view['id'] ?? 0)] = $view;
        }
        foreach ($userRows as $row) {
            $id = (int) ($row['ID'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $name = trim((string) $row['NAME'] . ' ' . (string) $row['LAST_NAME']);
            if ($name === '') {
                $name = (string) $row['LOGIN'];
            }
            $view = $viewsById[$id] ?? null;
            $photo = is_array($view) ? (string) ($view['photo'] ?? '') : '';
            $found[$id] = ['name' => $name, 'photo' => $photo];
        }

        return $found;
    }
}
