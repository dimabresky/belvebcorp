<?php

namespace Belveb\Awards;

use Bitrix\Main\Type\Date;

final class AwardInput
{
    /**
     * @param list<int> $userIds
     * @param array<string, mixed>|null $photo
     * @param array<string, mixed>|null $scan
     */
    public function __construct(
        public readonly int $typeId,
        public readonly array $userIds,
        public readonly ?Date $awardedAt,
        public readonly string $reason,
        public readonly string $badgeText,
        public readonly ?array $photo,
        public readonly ?array $scan,
        public readonly bool $removePhoto,
        public readonly bool $removeScan,
    ) {
    }
}
