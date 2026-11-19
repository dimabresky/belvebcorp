<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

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
     * @return array{items: list<array<string, mixed>>, nextCursor: int|null, unread: int, now: string}|null
     */
    public function listAction($cursor = 0, $limit = 20, $filter = 'all'): ?array
    {
        $cursor = is_numeric($cursor) ? (int) $cursor : -1;
        $limit = is_numeric($limit) ? (int) $limit : 0;
        $filter = is_string($filter) ? $filter : '';
        if ($cursor < 0 || $limit < 1 || $limit > 50 || ($filter !== 'all' && $filter !== 'unread')) {
            $this->fail('LIMIT');

            return null;
        }
        $userId = $this->userId();
        if ($userId < 1) {
            return null;
        }
        try {
            $page = NotificationService::page($userId, $cursor, $limit, $filter === 'unread');
            $items = [];
            foreach ($page->items as $item) {
                $items[] = [
                    'id' => $item['id'],
                    'recipientId' => $item['recipientId'],
                    'type' => $item['type'],
                    'isRead' => $item['isRead'],
                    'readAt' => $this->iso($item['readAt']),
                    'createdAt' => $this->iso($item['createdAt']),
                    'view' => $item['view'],
                ];
            }

            return [
                'items' => $items,
                'nextCursor' => $page->nextCursor,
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
