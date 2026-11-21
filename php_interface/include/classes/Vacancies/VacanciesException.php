<?php

namespace Belveb\Vacancies;

use Bitrix\Main\Localization\Loc;

/**
 * A refused vacancies operation. The code is the check that failed.
 */
final class VacanciesException extends \RuntimeException
{
    public function __construct(
        public readonly string $error,
        string $message = '',
    ) {
        if ($message === '') {
            Loc::loadMessages(__DIR__ . '/ApplicationService.php');
            Loc::loadMessages(__DIR__ . '/VacancyEvents.php');
            $loaded = Loc::getMessage('BELVEB_VACANCIES_ERR_' . strtoupper($error));
            $message = is_string($loaded) && $loaded !== '' ? $loaded : $error;
        }
        parent::__construct($message);
    }
}
