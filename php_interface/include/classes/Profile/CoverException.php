<?php

namespace Belveb\Profile;

/**
 * A refusal the cover popup can show. The message is already in Russian.
 */
final class CoverException extends \RuntimeException
{
    public function __construct(public readonly string $code, string $message)
    {
        parent::__construct($message);
    }
}
