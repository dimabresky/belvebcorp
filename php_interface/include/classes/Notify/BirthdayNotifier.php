<?php

namespace Belveb\Notify;

use Belveb\Birthday\CongratTable;
use Belveb\People\Employees;
use Bitrix\Main\Event;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

Loc::loadMessages(__FILE__);

final class BirthdayNotifier
{
    public static function onCongratulated(Event $event): void
    {
        try {
            self::notify($event->getParameters());
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.notify');
        }
    }

    /**
     * @param array<string, mixed> $congrat
     */
    public static function notify(array $congrat): string
    {
        $id = (int) ($congrat['ID'] ?? 0);
        $fromId = (int) ($congrat['FROM_USER_ID'] ?? 0);
        $toId = (int) ($congrat['TO_USER_ID'] ?? 0);
        if ($id < 1 || $fromId < 1 || $toId < 1 || $fromId === $toId) {
            $status = 'failed';
        } elseif (!self::activeEmployee($toId)) {
            $status = 'skipped';
        } else {
            $body = trim((string) ($congrat['MESSAGE'] ?? ''));
            if ($body === '') {
                $body = (string) Loc::getMessage('BELVEB_NOTIFY_BIRTHDAY_DEFAULT');
            }
            try {
                NotificationService::send(new Draft(
                    type: 'birthday',
                    audience: Audience::users([$toId]),
                    title: (string) Loc::getMessage('BELVEB_NOTIFY_BIRTHDAY_TITLE'),
                    body: $body,
                    payload: [
                        'congratId' => $id,
                        'sticker' => (string) ($congrat['STICKER'] ?? ''),
                        'stickerSrc' => (string) ($congrat['STICKER_SRC'] ?? ''),
                    ],
                    authorId: $fromId,
                    createdBy: $fromId,
                    sourceType: 'birthday_congrat',
                    sourceId: (string) $id,
                    dedupKey: 'birthday_congrat:' . $id,
                    dispatch: Draft::DISPATCH_NOW,
                ));
                $status = 'sent';
            } catch (\Throwable $exception) {
                AddMessage2Log('congrat ' . $id . ': ' . $exception->getMessage(), 'belveb.notify');
                $status = 'failed';
            }
        }

        if ($id > 0) {
            try {
                CongratTable::update($id, [
                    'UF_NOTIFY_STATUS' => $status,
                    'UF_NOTIFIED_AT' => $status === 'sent' ? new DateTime() : null,
                ]);
            } catch (\Throwable $exception) {
                AddMessage2Log('congrat ' . $id . ': ' . $exception->getMessage(), 'belveb.notify');
            }
        }

        return $status;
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
