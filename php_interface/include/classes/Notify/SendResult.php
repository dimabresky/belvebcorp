<?php

namespace Belveb\Notify;

final class SendResult
{
    public function __construct(
        public readonly int $messageId,
        public readonly int $recipients,
        public readonly bool $duplicate,
    ) {
    }
}
