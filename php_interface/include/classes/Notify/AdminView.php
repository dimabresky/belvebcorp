<?php

namespace Belveb\Notify;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\DateTime;

Loc::loadMessages(__FILE__);
Loc::loadMessages(__DIR__ . '/Type/UrgentType.php');

final class AdminView
{
    public const MANUAL_TYPES = ['urgent'];

    public static function statusName(string $status): string
    {
        $text = Loc::getMessage('BELVEB_NOTIFY_ADM_STATUS_' . strtoupper($status));

        return is_string($text) && $text !== '' ? $text : $status;
    }

    public static function typeName(string $code): string
    {
        $text = Loc::getMessage('BELVEB_NOTIFY_ADM_TYPE_' . strtoupper($code));

        return is_string($text) && $text !== '' ? $text : $code;
    }

    public static function audienceName(string $code): string
    {
        $text = Loc::getMessage('BELVEB_NOTIFY_ADM_AUDIENCE_' . strtoupper($code));

        return is_string($text) && $text !== '' ? $text : $code;
    }

    public static function sourceName(?string $sourceType, ?string $sourceId): string
    {
        if ($sourceType === null || $sourceType === '') {
            return '—';
        }
        $label = Loc::getMessage('BELVEB_NOTIFY_ADM_SOURCE_' . strtoupper($sourceType));
        $text = is_string($label) && $label !== '' ? $label : $sourceType;
        if ($sourceId !== null && $sourceId !== '') {
            $text .= ' #' . $sourceId;
        }

        return $text;
    }

    /**
     * @param array<string, mixed> $item
     */
    public static function summary(array $item): string
    {
        $title = trim((string) ($item['title'] ?? ''));
        if ($title !== '') {
            return $title;
        }
        $type = (string) ($item['type'] ?? '');
        if ($type === 'urgent') {
            return (string) Loc::getMessage('BELVEB_NOTIFY_URGENT_TITLE');
        }
        if ($type === 'meeting') {
            $payload = is_array($item['payload'] ?? null) ? $item['payload'] : [];
            $date = (string) ($payload['date'] ?? '');
            $from = (string) ($payload['timeFrom'] ?? '');
            $to = (string) ($payload['timeTo'] ?? '');
            $time = $from !== '' && $to !== '' ? $from . '–' . $to : $from;

            return trim($date . ' ' . $time);
        }
        if ($type === 'birthday' || $type === 'welcome') {
            return mb_substr((string) ($item['body'] ?? ''), 0, 80);
        }

        return '';
    }

    public static function errorText(NotifyException $exception): string
    {
        $map = [
            'audience' => 'BELVEB_NOTIFY_ADM_ERR_AUDIENCE',
            'users' => 'BELVEB_NOTIFY_ADM_ERR_USERS',
            'payload' => 'BELVEB_NOTIFY_ADM_ERR_PAYLOAD',
            'empty' => 'BELVEB_NOTIFY_ADM_ERR_EMPTY',
            'too_many' => 'BELVEB_NOTIFY_ADM_ERR_TOO_MANY',
            'storage' => 'BELVEB_NOTIFY_ADM_ERR_STORAGE',
            'type' => 'BELVEB_NOTIFY_ADM_ERR_TYPE',
        ];
        $key = $map[$exception->error] ?? '';
        if ($key === '') {
            return (string) Loc::getMessage('BELVEB_NOTIFY_ADM_ERR_GENERIC');
        }
        $text = (string) Loc::getMessage($key, ['#IDS#' => $exception->getMessage()]);

        return $text !== '' ? $text : (string) Loc::getMessage('BELVEB_NOTIFY_ADM_ERR_GENERIC');
    }

    /**
     * @param array<int, array<string, mixed>> $users
     */
    public static function userLabel(?int $userId, array $users, string $emptyPhrase): string
    {
        if ($userId === null || $userId < 1) {
            return (string) Loc::getMessage($emptyPhrase);
        }
        $user = $users[$userId] ?? null;
        if (!is_array($user)) {
            return (string) Loc::getMessage('BELVEB_NOTIFY_ADM_USER_DELETED', ['#ID#' => (string) $userId]);
        }
        $name = trim(
            (string) ($user['LAST_NAME'] ?? '')
            . ' ' . (string) ($user['NAME'] ?? '')
            . ' ' . (string) ($user['SECOND_NAME'] ?? '')
        );
        if ($name === '') {
            $name = (string) ($user['LOGIN'] ?? '');
        }

        return $name . ' [' . $userId . ']';
    }

    public static function formatDateTime(mixed $value): string
    {
        if (!$value instanceof DateTime) {
            return '—';
        }

        return $value->format('d.m.Y H:i');
    }
}
