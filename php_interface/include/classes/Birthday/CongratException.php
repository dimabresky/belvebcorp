<?php

namespace Belveb\Birthday;

/**
 * A refused congratulation. The code is one of the BELVEB_BIRTHDAY_ERROR_* keys.
 */
final class CongratException extends \RuntimeException
{
    public function __construct(public readonly string $error)
    {
        parent::__construct($error);
    }
}
