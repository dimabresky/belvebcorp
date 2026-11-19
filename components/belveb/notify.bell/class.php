<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Notify\NotificationService;
use Bitrix\Main\Engine\CurrentUser;

class NotifyBellComponent extends CBitrixComponent
{
    public const LIST_URL = '/profile/notifications/';

    public function onPrepareComponentParams($params): array
    {
        if (!is_array($params)) {
            $params = [];
        }
        $url = trim((string) ($params['LIST_URL'] ?? ''));
        if ($url === '' || $url[0] !== '/' || str_starts_with($url, '//')) {
            $url = self::LIST_URL;
        }
        $params['LIST_URL'] = $url;

        return $params;
    }

    public function executeComponent(): void
    {
        $userId = (int) CurrentUser::get()->getId();
        if ($userId < 1) {
            return;
        }

        try {
            $this->arResult['STATE'] = [
                'unread' => NotificationService::unreadCount($userId),
                'latestId' => NotificationService::latestId($userId),
                'seenId' => NotificationService::seenId($userId),
            ];
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.notify');
            $this->arResult['STATE'] = [
                'unread' => 0,
                'latestId' => 0,
                'seenId' => 0,
            ];
        }

        $this->arResult['POLL'] = NotificationService::POLL_SECONDS;
        $this->arResult['LIST_URL'] = (string) $this->arParams['LIST_URL'];
        $this->includeComponentTemplate();
    }
}
