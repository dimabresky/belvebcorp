<?php

namespace Belveb\Awards;

/**
 * A refused awards operation. The code is one of user, file.
 */
final class AwardsException extends \RuntimeException
{
    public function __construct(public readonly string $error, string $message = '')
    {
        parent::__construct($message !== '' ? $message : $error);
    }
}
