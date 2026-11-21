<?php

namespace Belveb\Landing;

final class Payload
{
    private const MAX = 200000;

    /**
     * @return array<string, mixed>
     */
    public static function decode(mixed $raw): array
    {
        if (!is_string($raw) || $raw === '' || strlen($raw) > self::MAX) {
            return [];
        }

        $json = base64_decode($raw, true);
        if ($json === false || $json === '') {
            return [];
        }

        $data = json_decode($json, true);

        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function encode(array $fields): string
    {
        $json = json_encode(
            ['data' => ['data' => $fields]],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );

        return base64_encode($json);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function fields(array $payload): array
    {
        $data = $payload['data']['data'] ?? null;

        return is_array($data) ? $data : [];
    }
}
