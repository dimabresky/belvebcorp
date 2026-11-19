<?php

namespace Belveb\Notify\Type;

use Belveb\Birthday\Stickers;
use Belveb\Notify\NotifyException;

final class BirthdayType implements TypeInterface
{
    public function code(): string
    {
        return 'birthday';
    }

    public function normalizePayload(array $payload): array
    {
        $allowed = [
            'congratId' => true,
            'sticker' => true,
            'stickerSrc' => true,
        ];
        if (array_diff_key($payload, $allowed) !== []) {
            throw new NotifyException('payload');
        }
        $congratId = (int) ($payload['congratId'] ?? 0);
        if ($congratId < 1) {
            throw new NotifyException('payload');
        }
        $sticker = mb_substr(trim((string) ($payload['sticker'] ?? '')), 0, 32);
        if ($sticker !== '' && !isset(Stickers::LIST[$sticker])) {
            throw new NotifyException('payload');
        }
        $stickerSrc = trim((string) ($payload['stickerSrc'] ?? ''));
        if ($sticker !== '' && $stickerSrc === '') {
            $stickerSrc = Stickers::src($sticker);
        }

        return [
            'congratId' => $congratId,
            'sticker' => $sticker,
            'stickerSrc' => $stickerSrc,
        ];
    }

    public function cleanBody(string $body): string
    {
        $text = strip_tags($body);
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        if (!is_string($text)) {
            $text = '';
        }
        $text = trim($text);
        if (mb_strlen($text) > 2500) {
            throw new NotifyException('payload');
        }

        return $text;
    }

    public function view(array $message, array $authors): array
    {
        $payload = $message['payload'];
        $authorId = $message['authorId'];

        return [
            'author' => $authorId !== null && isset($authors[$authorId]) ? $authors[$authorId] : null,
            'text' => $message['body'],
            'sticker' => (string) ($payload['sticker'] ?? ''),
            'stickerSrc' => (string) ($payload['stickerSrc'] ?? ''),
        ];
    }
}
