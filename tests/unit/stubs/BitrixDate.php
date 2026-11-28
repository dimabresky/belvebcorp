<?php
/**
 * Mock Bitrix\Main\Type\Date for standalone unit tests (without Bitrix core).
 */

namespace Bitrix\Main\Type;

class Date
{
    private string $value;

    public function __construct(?string $value = null, string $format = 'Y-m-d')
    {
        if ($value === null) {
            // Default to today
            $this->value = date('Y-m-d');
        } elseif ($format === 'Y-m-d') {
            $this->value = $value;
        } else {
            $dt = \DateTime::createFromFormat($format, $value);
            $this->value = $dt ? $dt->format('Y-m-d') : $value;
        }
    }

    public function format(string $format): string
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $this->value);
        return $dt ? $dt->format($format) : $this->value;
    }

    public function getTimestamp(): int
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $this->value);
        return $dt ? $dt->getTimestamp() : 0;
    }
}
