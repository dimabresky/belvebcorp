<?php

namespace Belveb\Auth;

/**
 * A refused auth step. The code is failed, unavailable, rejected, access_denied, host, port, tls, attribute or email.
 */
final class AuthException extends \RuntimeException
{
    public function __construct(public readonly string $error)
    {
        parent::__construct($error);
    }
}
