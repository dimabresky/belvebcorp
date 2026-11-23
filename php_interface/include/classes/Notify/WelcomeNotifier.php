<?php

namespace Belveb\Notify;

use Belveb\People\Employees;
use Bitrix\Main\Event;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UserTable;

Loc::loadMessages(__DIR__ . '/Type/WelcomeType.php');

/**
 * Delivers one welcome greeting to the newcomer. A failed send leaves the greeting row in place.
 */
final class WelcomeNotifier
{
    public static function onWelcomed(Event $event): void
    {
        try {
            self::notify($event->getParameters());
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.notify');
        }
    }

    /**
     * @param array<string, mixed> $welcome
     */
    public static function notify(array $welcome): string
    {
        $id = (int) ($welcome['ID'] ?? 0);
        $fromId = (int) ($welcome['FROM_ID'] ?? 0);
        $toId = (int) ($welcome['TO_ID'] ?? 0);
        if ($id < 1 || $fromId < 1 || $toId < 1 || $fromId === $toId) {
            return 'failed';
        }
        if (!self::activeEmployee($toId)) {
            return 'skipped';
        }

        $body = trim((string) ($welcome['MESSAGE'] ?? ''));
        if ($body === '') {
            return 'failed';
        }

        try {
            NotificationService::send(new Draft(
                type: 'welcome',
                audience: Audience::users([$toId]),
                title: (string) Loc::getMessage('BELVEB_WELCOME_NOTIFY_HEADING'),
                body: $body,
                payload: ['congratId' => $id],
                authorId: $fromId,
                createdBy: $fromId,
                sourceType: 'welcome',
                sourceId: (string) $id,
                dedupKey: 'welcome:' . $id,
                dispatch: Draft::DISPATCH_NOW,
            ));
        } catch (\Throwable $exception) {
            AddMessage2Log('welcome ' . $id . ': ' . $exception->getMessage(), 'belveb.notify');

            return 'failed';
        }

        return 'sent';
    }

    private static function activeEmployee(int $userId): bool
    {
        $row = UserTable::getList([
            'filter' => array_merge(Employees::baseFilter(), ['=ID' => $userId]),
            'select' => ['ID'],
            'limit' => 1,
            'data_doubling' => false,
        ])->fetch();

        return is_array($row);
    }
}
