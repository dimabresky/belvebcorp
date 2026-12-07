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
            $this->value = date('Y-m-d');

            return;
        }
        if ($format === 'Y-m-d') {
            $this->value = $value;

            return;
        }
        $dt = \DateTime::createFromFormat($format, $value);
        $errors = \DateTime::getLastErrors();
        $clean = $errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0);
        if (!$dt instanceof \DateTime || !$clean) {
            throw new \Bitrix\Main\ObjectException('Invalid date');
        }
        $this->value = $dt->format('Y-m-d');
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

class DateTime extends Date
{
    public function __construct(?string $value = null, string $format = 'Y-m-d H:i:s')
    {
        if ($value === null) {
            parent::__construct(date('Y-m-d'), 'Y-m-d');

            return;
        }
        $dt = \DateTime::createFromFormat($format, $value);
        $errors = \DateTime::getLastErrors();
        $clean = $errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0);
        if (!$dt instanceof \DateTime || !$clean) {
            throw new \Bitrix\Main\ObjectException('Invalid datetime');
        }
        parent::__construct($dt->format('Y-m-d'), 'Y-m-d');
    }
}
