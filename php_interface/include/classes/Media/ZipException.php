<?php

namespace Belveb\Media;

/**
 * A refused archive request. The reason is one of: invalid, forbidden, empty, too_many, too_big,
 * busy_user, busy_server. The limit is the number the message needs (photos or bytes).
 */
final class ZipException extends \RuntimeException
{
    public function __construct(public readonly string $reason, public readonly int $limit = 0)
    {
        parent::__construct($reason);
    }
}
