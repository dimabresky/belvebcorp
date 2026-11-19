<?php

namespace Belveb\Notify;

use Bitrix\Main\Type\DateTime;

final class ItemView
{
    /**
     * @param array{id: int, recipientId: int, type: string, isRead: bool, readAt: DateTime|null, createdAt: DateTime, view: array<string, mixed>} $item
     * @return array{id: int, recipientId: int, type: string, isRead: bool, readAt: string|null, createdAt: string|null, view: array<string, mixed>}
     */
    public static function toArray(array $item): array
    {
        return [
            'id' => (int) $item['id'],
            'recipientId' => (int) $item['recipientId'],
            'type' => (string) $item['type'],
            'isRead' => (bool) $item['isRead'],
            'readAt' => self::iso($item['readAt'] ?? null),
            'createdAt' => self::iso($item['createdAt'] ?? null),
            'view' => is_array($item['view'] ?? null) ? $item['view'] : [],
        ];
    }

    private static function iso(mixed $value): ?string
    {
        return $value instanceof DateTime ? $value->format('c') : null;
    }
}
