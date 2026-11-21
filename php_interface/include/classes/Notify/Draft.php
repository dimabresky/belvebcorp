<?php

namespace Belveb\Notify;

use Bitrix\Main\Type\DateTime;

final class Draft
{
    public const DISPATCH_AUTO = 'auto';

    public const DISPATCH_QUEUE = 'queue';

    public const DISPATCH_NOW = 'now';

    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly string $type,
        public readonly Audience $audience,
        public readonly string $title = '',
        public readonly string $body = '',
        public readonly array $payload = [],
        public readonly ?int $authorId = null,
        public readonly ?int $createdBy = null,
        public readonly ?string $sourceType = null,
        public readonly ?string $sourceId = null,
        public readonly ?string $dedupKey = null,
        public readonly ?DateTime $expiresAt = null,
        public readonly bool $notifyAuthor = false,
        public readonly string $dispatch = self::DISPATCH_AUTO,
    ) {
    }
}
