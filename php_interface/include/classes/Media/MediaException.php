<?php

namespace Belveb\Media;

/**
 * A refused media operation. The code is a BELVEB_MEDIA_ERR_* key.
 */
final class MediaException extends \RuntimeException
{
    public function __construct(public readonly string $error, public readonly string $detail = '')
    {
        parent::__construct($error);
    }
}
