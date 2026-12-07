<?php

namespace Belveb\Notify\Type;

use Belveb\Notify\NotifyException;
use Bitrix\Main\Type\Date;

final class MeetingType implements TypeInterface
{
    private const KINDS = ['invite', 'moved', 'changed', 'cancelled'];

    public function code(): string
    {
        return 'meeting';
    }

    public function normalizePayload(array $payload): array
    {
        $allowed = [
            'bookingId' => true,
            'roomName' => true,
            'date' => true,
            'timeFrom' => true,
            'timeTo' => true,
            'participantsTotal' => true,
            'kind' => true,
            'changes' => true,
            'changeSummary' => true,
        ];
        if (array_diff_key($payload, $allowed) !== []) {
            throw new NotifyException('payload');
        }
        $bookingId = (int) ($payload['bookingId'] ?? 0);
        if ($bookingId < 1) {
            throw new NotifyException('payload');
        }
        $roomName = mb_substr(trim((string) ($payload['roomName'] ?? '')), 0, 255);
        $date = trim((string) ($payload['date'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            throw new NotifyException('payload');
        }
        try {
            new Date($date, 'Y-m-d');
        } catch (\Throwable) {
            throw new NotifyException('payload');
        }
        $timeFrom = self::time($payload['timeFrom'] ?? null);
        $timeTo = self::time($payload['timeTo'] ?? null);
        if ($timeTo <= $timeFrom) {
            throw new NotifyException('payload');
        }
        if (!array_key_exists('participantsTotal', $payload) || !is_numeric($payload['participantsTotal'])) {
            throw new NotifyException('payload');
        }
        $participantsTotal = (int) $payload['participantsTotal'];
        if ($participantsTotal < 0) {
            throw new NotifyException('payload');
        }
        $kind = trim((string) ($payload['kind'] ?? 'invite'));
        if ($kind === '') {
            $kind = 'invite';
        }
        if (!in_array($kind, self::KINDS, true)) {
            throw new NotifyException('payload');
        }

        $changes = [];
        if (array_key_exists('changes', $payload) && is_array($payload['changes'])) {
            foreach ($payload['changes'] as $field) {
                $code = trim((string) $field);
                if ($code !== '') {
                    $changes[] = $code;
                }
            }
        }
        $changeSummary = mb_substr(trim((string) ($payload['changeSummary'] ?? '')), 0, 500);

        return [
            'bookingId' => $bookingId,
            'roomName' => $roomName,
            'date' => $date,
            'timeFrom' => $timeFrom,
            'timeTo' => $timeTo,
            'participantsTotal' => $participantsTotal,
            'kind' => $kind,
            'changes' => $changes,
            'changeSummary' => $changeSummary,
        ];
    }

    public function cleanBody(string $body): string
    {
        return '';
    }

    public function view(array $message, array $authors): array
    {
        $payload = $message['payload'];
        $authorId = $message['authorId'];

        return [
            'author' => $authorId !== null && isset($authors[$authorId]) ? $authors[$authorId] : null,
            'title' => $message['title'],
            'othersCount' => max(0, (int) ($payload['participantsTotal'] ?? 0) - 1),
            'time' => (string) ($payload['timeFrom'] ?? '') . '–' . (string) ($payload['timeTo'] ?? ''),
            'date' => (string) ($payload['date'] ?? ''),
            'dateText' => self::dateText((string) ($payload['date'] ?? '')),
            'room' => (string) ($payload['roomName'] ?? ''),
            'kind' => (string) ($payload['kind'] ?? 'invite'),
            'changeSummary' => (string) ($payload['changeSummary'] ?? ''),
        ];
    }

    private static function time(mixed $value): string
    {
        $time = trim((string) $value);
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time) !== 1) {
            throw new NotifyException('payload');
        }

        return $time;
    }

    private static function dateText(string $date): string
    {
        if ($date === '') {
            return '';
        }
        try {
            $parsed = new Date($date, 'Y-m-d');
        } catch (\Throwable) {
            return '';
        }

        return (string) FormatDate('j F', $parsed->getTimestamp());
    }
}
