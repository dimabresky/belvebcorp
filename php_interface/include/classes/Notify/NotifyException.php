<?php

namespace Belveb\Notify;

/**
 * A refused notification operation. The code is one of storage, type, audience, users, payload, empty, too_many, ids.
 */
final class NotifyException extends \RuntimeException
{
    public function __construct(public readonly string $error, string $message = '')
    {
        parent::__construct($message !== '' ? $message : $error);
    }
}
