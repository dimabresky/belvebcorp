<?php

namespace Belveb\Notify;

use Bitrix\Main\Type\DateTime;

final class Page
{
    /**
     * @param list<array{id: int, recipientId: int, type: string, isRead: bool, readAt: DateTime|null, createdAt: DateTime, view: array<string, mixed>}> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly ?int $nextCursor,
    ) {
    }
}
