<?php

namespace Belveb\User;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UserConsent\Internals\AgreementTable;
use RuntimeException;

Loc::loadLanguageFile(__FILE__, 'ru');

/**
 * Active Bitrix agreements for colleague visibility codes. A repeat run does not change an existing label.
 */
final class VisibilityConsentsInstaller
{
    /**
     * @return array{created: list<string>}
     */
    public function install(): array
    {
        $created = [];
        foreach ($this->definitions() as $definition) {
            if ($this->ensure($definition)) {
                $created[] = $definition['CODE'];
            }
        }

        return ['created' => $created];
    }

    /**
     * @param array{CODE: string, LABEL: string} $definition
     */
    private function ensure(array $definition): bool
    {
        $code = (string) $definition['CODE'];
        $existing = AgreementTable::getList([
            'filter' => ['=CODE' => $code],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        if (is_array($existing)) {
            return false;
        }

        $result = AgreementTable::add([
            'CODE' => $code,
            'NAME' => $code,
            'ACTIVE' => 'Y',
            'TYPE' => 'C',
            'AGREEMENT_TEXT' => $this->phrase('BELVEB_CONSENT_' . $code),
            'LABEL_TEXT' => $definition['LABEL'],
            'USE_URL' => 'N',
            'URL' => '',
            'IS_AGREEMENT_TEXT_HTML' => 'N',
        ]);
        if (!$result->isSuccess()) {
            throw new RuntimeException($code . ': ' . implode('; ', $result->getErrorMessages()));
        }

        return true;
    }

    /**
     * @return list<array{CODE: string, LABEL: string}>
     */
    private function definitions(): array
    {
        return [
            [
                'CODE' => ColleagueVisibility::CODE_AVATAR,
                'LABEL' => $this->phrase('BELVEB_CONSENT_SHOW_AVATAR'),
            ],
            [
                'CODE' => ColleagueVisibility::CODE_WORK_PHONE,
                'LABEL' => $this->phrase('BELVEB_CONSENT_SHOW_WORK_PHONE'),
            ],
            [
                'CODE' => ColleagueVisibility::CODE_MOBILE,
                'LABEL' => $this->phrase('BELVEB_CONSENT_SHOW_MOBILE'),
            ],
            [
                'CODE' => ColleagueVisibility::CODE_BIRTHDAY,
                'LABEL' => $this->phrase('BELVEB_CONSENT_SHOW_BIRTHDAY'),
            ],
        ];
    }

    private function phrase(string $code): string
    {
        $message = Loc::getMessage($code, null, 'ru');
        if (!is_string($message) || $message === '') {
            throw new RuntimeException('Missing phrase ' . $code);
        }

        return $message;
    }
}