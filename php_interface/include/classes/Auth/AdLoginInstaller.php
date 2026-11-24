<?php

namespace Belveb\Auth;

use Bitrix\Main\Localization\Loc;
use RuntimeException;

Loc::loadLanguageFile(__FILE__, 'ru');
Loc::loadLanguageFile(__FILE__, 'en');

/**
 * Adds UF_AD_LOGIN on the user. A second run only refreshes the label and help.
 */
final class AdLoginInstaller
{
    /**
     * @return array{created: bool}
     */
    public function install(): array
    {
        $userField = new \CUserTypeEntity();
        $labels = [
            'ru' => $this->phrase('BELVEB_AUTH_UF_AD_LOGIN'),
            'en' => $this->phrase('BELVEB_AUTH_UF_AD_LOGIN', 'en'),
        ];
        $help = [
            'ru' => $this->phrase('BELVEB_AUTH_UF_AD_LOGIN_HELP'),
            'en' => $this->phrase('BELVEB_AUTH_UF_AD_LOGIN_HELP', 'en'),
        ];
        $found = $userField->GetList([], [
            'ENTITY_ID' => 'USER',
            'FIELD_NAME' => 'UF_AD_LOGIN',
        ])->Fetch();
        if (is_array($found)) {
            $updated = $userField->Update((int) $found['ID'], [
                'EDIT_FORM_LABEL' => $labels,
                'LIST_COLUMN_LABEL' => $labels,
                'LIST_FILTER_LABEL' => $labels,
                'HELP_MESSAGE' => $help,
            ]);
            if ($updated !== true) {
                throw new RuntimeException('UF_AD_LOGIN help was not updated. ' . $this->lastError());
            }

            return ['created' => false];
        }

        $added = $userField->Add([
            'ENTITY_ID' => 'USER',
            'FIELD_NAME' => 'UF_AD_LOGIN',
            'USER_TYPE_ID' => 'string',
            'XML_ID' => 'UF_AD_LOGIN',
            'SORT' => 510,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'I',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [
                'DEFAULT_VALUE' => '',
                'SIZE' => 40,
                'ROWS' => 1,
                'MIN_LENGTH' => 0,
                'MAX_LENGTH' => 255,
                'REGEXP' => '',
            ],
            'EDIT_FORM_LABEL' => $labels,
            'LIST_COLUMN_LABEL' => $labels,
            'LIST_FILTER_LABEL' => $labels,
            'HELP_MESSAGE' => $help,
        ]);
        if (!$added) {
            throw new RuntimeException('UF_AD_LOGIN was not created. ' . $this->lastError());
        }

        return ['created' => true];
    }

    private function phrase(string $code, string $language = 'ru'): string
    {
        $message = Loc::getMessage($code, null, $language);
        if (!is_string($message) || $message === '') {
            throw new RuntimeException('Missing phrase ' . $code);
        }

        return $message;
    }

    private function lastError(): string
    {
        global $APPLICATION;

        $exception = is_object($APPLICATION) ? $APPLICATION->GetException() : null;
        $error = is_object($exception) ? (string) $exception->GetString() : '';
        if (is_object($APPLICATION)) {
            $APPLICATION->ResetException();
        }

        return $error;
    }
}
