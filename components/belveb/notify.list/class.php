<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Notify\ItemView;
use Belveb\Notify\NotificationService;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Type\DateTime;

final class NotifyListComponent extends CBitrixComponent
{
    public const PAGE_SIZE = 20;

    public function executeComponent(): void
    {
        $userId = (int) CurrentUser::get()->getId();
        if ($userId < 1) {
            return;
        }

        $tab = (string) ($this->request['tab'] ?? '');
        if (!in_array($tab, ['all', 'unread', 'read'], true)) {
            $tab = 'all';
        }
        $q = trim((string) preg_replace('/\s+/u', ' ', (string) ($this->request['q'] ?? '')));
        $qLength = mb_strlen($q);
        if ($qLength === 1 || $qLength > 100) {
            $q = '';
        }
        $page = $this->request['page'];
        $page = is_numeric($page) ? max(1, (int) $page) : 1;

        try {
            $result = NotificationService::pageNumbered($userId, $page, self::PAGE_SIZE, $tab, $q);
            $counts = NotificationService::counts($userId, $q, 0);
            $this->arResult['STATE'] = [
                'items' => array_map([ItemView::class, 'toArray'], $result->items),
                'total' => $result->total,
                'page' => $result->page,
                'pages' => $result->pages,
                'counts' => $counts,
                'latestId' => NotificationService::latestId($userId),
                'tab' => $tab,
                'q' => $q,
                'now' => (new DateTime())->format('c'),
                'status' => $result->items !== [] ? 'ready' : ($q !== '' ? 'notFound' : 'empty'),
            ];
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.notify');
            $this->arResult['STATE'] = [
                'items' => [],
                'total' => 0,
                'page' => 1,
                'pages' => 1,
                'counts' => ['all' => 0, 'unread' => 0, 'read' => 0, 'newer' => 0, 'latestId' => 0],
                'latestId' => 0,
                'tab' => $tab,
                'q' => $q,
                'now' => (new DateTime())->format('c'),
                'status' => 'error',
            ];
        }

        $this->arResult['POLL'] = NotificationService::POLL_SECONDS;
        $this->arResult['PAGE_SIZE'] = self::PAGE_SIZE;
        $this->includeComponentTemplate();
    }
}
