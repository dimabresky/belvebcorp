<?php

namespace Belveb\Notify\Type;

use Belveb\Notify\NotifyException;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

final class WelcomeType implements TypeInterface
{
    public function code(): string
    {
        return 'welcome';
    }

    public function normalizePayload(array $payload): array
    {
        if (array_diff_key($payload, ['congratId' => true]) !== []) {
            throw new NotifyException('payload');
        }
        $congratId = (int) ($payload['congratId'] ?? 0);
        if ($congratId < 1) {
            throw new NotifyException('payload');
        }

        return ['congratId' => $congratId];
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
        if ($text === '' || mb_strlen($text) > 2500) {
            throw new NotifyException('payload');
        }

        return $text;
    }

    public function view(array $message, array $authors): array
    {
        $authorId = $message['authorId'];
        $author = $authorId !== null && isset($authors[$authorId]) ? $authors[$authorId] : null;
        $name = is_array($author) ? trim((string) ($author['name'] ?? '')) : '';
        $title = $name !== ''
            ? (string) Loc::getMessage('BELVEB_WELCOME_NOTIFY_TITLE', ['#NAME#' => $name])
            : (string) Loc::getMessage('BELVEB_WELCOME_NOTIFY_HEADING');

        return [
            'author' => $author,
            'text' => $message['body'],
            'title' => $title,
        ];
    }
}
