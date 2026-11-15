<?php

namespace Belveb\Absence;

/**
 * A refusal the profile can show. The message is already in Russian.
 */
final class AbsenceException extends \RuntimeException
{
    public function __construct(string $message, public readonly bool $storage = false)
    {
        parent::__construct($message);
    }
}
