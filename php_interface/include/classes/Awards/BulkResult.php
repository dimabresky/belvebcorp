<?php

namespace Belveb\Awards;

final class BulkResult
{
    /**
     * @param list<int> $created
     * @param list<array{userId: int, name: string, error: string, context?: array<string, scalar|null>}> $skipped
     */
    public function __construct(
        public readonly ?string $batchId,
        public readonly array $created,
        public readonly array $skipped,
    ) {
    }
}
