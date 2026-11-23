<?php

namespace Belveb\Welcome;

/**
 * A refused greeting. The code is auth, self, not_new, empty, too_long, already or storage.
 */
final class WelcomeException extends \RuntimeException
{
    public function __construct(public readonly string $error)
    {
        parent::__construct($error);
    }
}
