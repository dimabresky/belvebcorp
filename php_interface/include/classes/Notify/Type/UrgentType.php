<?php

namespace Belveb\Notify\Type;

use Belveb\Notify\Html;
use Belveb\Notify\NotifyException;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

final class UrgentType implements TypeInterface
{
    public function code(): string
    {
        return 'urgent';
    }

    public function normalizePayload(array $payload): array
    {
        if ($payload !== []) {
            throw new NotifyException('payload');
        }

        return [];
    }

    public function cleanBody(string $body): string
    {
        return Html::clean($body);
    }

    public function view(array $message, array $authors): array
    {
        $title = $message['title'];
        if ($title === '') {
            $title = (string) Loc::getMessage('BELVEB_NOTIFY_URGENT_TITLE');
        }
        $authorId = $message['authorId'];

        return [
            'title' => $title,
            'html' => $message['body'],
            'author' => $authorId !== null && isset($authors[$authorId]) ? $authors[$authorId] : null,
        ];
    }
}
