<?php

namespace Belveb\Vacancies;

/**
 * One application submitted from the public form.
 */
final class ApplicationInput
{
    /**
     * @param array<string, mixed>|null $resume
     */
    public function __construct(
        public readonly int $vacancyId,
        public readonly int $userId,
        public readonly string $comment,
        public readonly ?array $resume,
        public readonly bool $consent,
    ) {
    }
}
