<?php

namespace Belveb\Notify\Type;

use Bitrix\Main\Type\DateTime;

interface TypeInterface
{
    public function code(): string;

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function normalizePayload(array $payload): array;

    public function cleanBody(string $body): string;

    /**
     * @param array{id: int, title: string, body: string, payload: array<string, mixed>, authorId: int|null, createdAt: DateTime} $message
     * @param array<int, array{id: int, name: string, avatar: array<string, mixed>}> $authors
     * @return array<string, mixed>
     */
    public function view(array $message, array $authors): array;
}
