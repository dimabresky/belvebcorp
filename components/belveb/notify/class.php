<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Notify\ItemView;
use Belveb\Notify\NotificationService;
use Belveb\Notify\NotifyException;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\DateTime;

Loc::loadMessages(__FILE__);

class NotifyComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function configureActions(): array
    {
        $filters = [
            'prefilters' => [
                new Authentication(),
                new HttpMethod([HttpMethod::METHOD_POST]),
                new Csrf(),
            ],
        ];

        return [
            'list' => $filters,
            'unread' => $filters,
            'counts' => $filters,
            'seen' => $filters,
            'read' => $filters,
            'readAll' => $filters,
            'hide' => $filters,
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
        return [];
    }

    public function executeComponent(): void
    {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function listAction($cursor = 0, $limit = 20, $filter = 'all', $page = null, $q = ''): ?array
    {
        $cursor = is_numeric($cursor) ? (int) $cursor : -1;
        $limit = is_numeric($limit) ? (int) $limit : 0;
        $filter = is_string($filter) ? $filter : '';
        $query = $this->queryParam($q);
        if (
            $query === null
            || $cursor < 0
            || $limit < 1
            || $limit > 50
            || !in_array($filter, ['all', 'unread', 'read'], true)
        ) {
            $this->fail('LIMIT');

            return null;
        }
        $pageNumber = $this->pageParam($page);
        if ($pageNumber === false) {
            $this->fail('LIMIT');

            return null;
        }
        if ($pageNumber !== null && $cursor > 0) {
            $this->fail('LIMIT');

            return null;
        }
        $userId = $this->userId();
        if ($userId < 1) {
            return null;
        }
        try {
            if ($pageNumber !== null) {
                $result = NotificationService::pageNumbered($userId, $pageNumber, $limit, $filter, $query);

                return [
                    'items' => array_map([ItemView::class, 'toArray'], $result->items),
                    'total' => $result->total,
                    'page' => $result->page,
                    'pages' => $result->pages,
                    'unread' => NotificationService::unreadCount($userId),
                    'latestId' => NotificationService::latestId($userId),
                    'now' => $this->iso(new DateTime()),
                ];
            }
            $cursorPage = NotificationService::page($userId, $cursor, $limit, false, $query, $filter);

            return [
                'items' => array_map([ItemView::class, 'toArray'], $cursorPage->items),
                'nextCursor' => $cursorPage->nextCursor,
                'unread' => NotificationService::unreadCount($userId),
                'now' => $this->iso(new DateTime()),
            ];
        } catch (NotifyException $exception) {
            $this->fromException($exception);

            return null;
        } catch (\Throwable $exception) {
            $this->internal($exception);

            return null;
        }
    }

    /**
     * @return array{all: int, unread: int, read: int, newer: int, latestId: int}|null
     */
    public function countsAction($q = '', $afterId = 0): ?array
    {
        $query = $this->queryParam($q);
        $afterId = is_numeric($afterId) ? (int) $afterId : -1;
        if ($query === null || $afterId < 0) {
            $this->fail('LIMIT');

            return null;
        }
        $userId = $this->userId();
        if ($userId < 1) {
            return null;
        }
        try {
            return NotificationService::counts($userId, $query, $afterId);
        } catch (NotifyException $exception) {
            $this->fromException($exception);

            return null;
        } catch (\Throwable $exception) {
            $this->internal($exception);

            return null;
        }
    }

    /**
     * @return array{unread: int, latestId: int, seenId: int, pollAfter: int, now: string}|null
     */
    public function unreadAction(): ?array
    {
        $userId = $this->userId();
        if ($userId < 1) {
            return null;
        }
        try {
            return [
                'unread' => NotificationService::unreadCount($userId),
                'latestId' => NotificationService::latestId($userId),
                'seenId' => NotificationService::seenId($userId),
                'pollAfter' => NotificationService::POLL_SECONDS,
                'now' => $this->iso(new DateTime()),
            ];
        } catch (NotifyException $exception) {
            $this->fromException($exception);

            return null;
        } catch (\Throwable $exception) {
            $this->internal($exception);

            return null;
        }
    }

    /**
     * @return array{seenId: int}|null
     */
    public function seenAction($latestId = 0): ?array
    {
        $latestId = is_numeric($latestId) ? (int) $latestId : -1;
        if ($latestId < 0) {
            $this->fail('LIMIT');

            return null;
        }
        $userId = $this->userId();
        if ($userId < 1) {
            return null;
        }
        try {
            return [
                'seenId' => NotificationService::markSeen($userId, $latestId),
            ];
        } catch (NotifyException $exception) {
            $this->fromException($exception);

            return null;
        } catch (\Throwable $exception) {
            $this->internal($exception);

            return null;
        }
    }

    /**
     * @return array{updated: int, unread: int}|null
     */
    public function readAction($ids = []): ?array
    {
        $userId = $this->userId();
        if ($userId < 1) {
            return null;
        }
        $messageIds = $this->ids($ids);
        if ($messageIds === null) {
            return null;
        }
        try {
            $updated = NotificationService::markRead($userId, $messageIds);

            return [
                'updated' => $updated,
                'unread' => NotificationService::unreadCount($userId),
            ];
        } catch (NotifyException $exception) {
            $this->fromException($exception);

            return null;
        } catch (\Throwable $exception) {
            $this->internal($exception);

            return null;
        }
    }

    /**
     * @return array{updated: int, unread: int}|null
     */
    public function readAllAction(): ?array
    {
        $userId = $this->userId();
        if ($userId < 1) {
            return null;
        }
        try {
            $updated = NotificationService::markAllRead($userId);

            return [
                'updated' => $updated,
                'unread' => NotificationService::unreadCount($userId),
            ];
        } catch (NotifyException $exception) {
            $this->fromException($exception);

            return null;
        } catch (\Throwable $exception) {
            $this->internal($exception);

            return null;
        }
    }

    /**
     * @return array{hidden: int, unread: int}|null
     */
    public function hideAction($ids = []): ?array
    {
        $userId = $this->userId();
        if ($userId < 1) {
            return null;
        }
        $messageIds = $this->ids($ids);
        if ($messageIds === null) {
            return null;
        }
        try {
            $hidden = NotificationService::hide($userId, $messageIds);

            return [
                'hidden' => $hidden,
                'unread' => NotificationService::unreadCount($userId),
            ];
        } catch (NotifyException $exception) {
            $this->fromException($exception);

            return null;
        } catch (\Throwable $exception) {
            $this->internal($exception);

            return null;
        }
    }

    private function userId(): int
    {
        return (int) CurrentUser::get()->getId();
    }

    private function queryParam(mixed $q): ?string
    {
        if ($q === null) {
            $q = '';
        }
        if (!is_string($q) && !is_int($q) && !is_float($q)) {
            return null;
        }
        $q = trim((string) preg_replace('/\s+/u', ' ', (string) $q));
        $length = mb_strlen($q);
        if ($length === 1 || $length > 100) {
            return null;
        }

        return $q;
    }

    private function pageParam(mixed $page): int|false|null
    {
        if ($page === null || $page === '') {
            return null;
        }
        if (is_int($page)) {
            $number = $page;
        } elseif (is_string($page) && ctype_digit($page)) {
            $number = (int) $page;
        } else {
            return false;
        }
        if ($number < 1) {
            return false;
        }

        return $number;
    }

    /**
     * @return list<int>|null
     */
    private function ids(mixed $ids): ?array
    {
        if (!is_array($ids) || $ids === [] || count($ids) > 100) {
            $this->fail('IDS');

            return null;
        }
        $clean = [];
        foreach ($ids as $id) {
            if (is_int($id)) {
                $n = $id;
            } elseif (is_string($id) && ctype_digit($id)) {
                $n = (int) $id;
            } else {
                $this->fail('IDS');

                return null;
            }
            if ($n < 1) {
                $this->fail('IDS');

                return null;
            }
            $clean[] = $n;
        }

        return $clean;
    }

    private function fromException(NotifyException $exception): void
    {
        if ($exception->error === 'storage') {
            $this->fail('STORAGE');

            return;
        }
        if ($exception->error === 'ids') {
            $this->fail('IDS');

            return;
        }
        $this->internal($exception);
    }

    private function fail(string $suffix): void
    {
        $code = 'BELVEB_NOTIFY_' . $suffix;
        $this->errors->setError(new Error((string) Loc::getMessage($code), $code));
    }

    private function internal(\Throwable $exception): void
    {
        AddMessage2Log($exception->getMessage(), 'belveb.notify');
        $this->fail('INTERNAL');
    }

    private function iso(?DateTime $value): ?string
    {
        return $value instanceof DateTime ? $value->format('c') : null;
    }
}
