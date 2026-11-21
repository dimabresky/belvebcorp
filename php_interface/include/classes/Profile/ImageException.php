<?php

namespace Belveb\Profile;

/**
 * A picture the profile will not store. The reason is a short code, not a phrase.
 */
final class ImageException extends \RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
