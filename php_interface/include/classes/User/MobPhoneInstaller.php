<?php

namespace Belveb\User;

use Bitrix\Main\Localization\Loc;
use RuntimeException;

Loc::loadLanguageFile(__FILE__, 'ru');
Loc::loadLanguageFile(__FILE__, 'en');

/**
 * Adds UF_MOB_PHONE on the user (multiple string). A second run leaves the field as an admin saved it.
 */
final class MobPhoneInstaller
{
    /**
     * @return array{created: bool}
     */
    public function install(): array
    {
        $userField = new \CUserTypeEntity();
        $found = $userField->GetList([], [
            'ENTITY_ID' => 'USER',
            'FIELD_NAME' => MobPhones::FIELD,
        ])->Fetch();
        if (is_array($found)) {
            return ['created' => false];
        }

        $labels = [
            'ru' => $this->phrase('BELVEB_USER_UF_MOB_PHONE'),
            'en' => $this->phrase('BELVEB_USER_UF_MOB_PHONE', 'en'),
        ];
        $help = [
            'ru' => $this->phrase('BELVEB_USER_UF_MOB_PHONE_HELP'),
            'en' => $this->phrase('BELVEB_USER_UF_MOB_PHONE_HELP', 'en'),
        ];
        $added = $userField->Add([
            'ENTITY_ID' => 'USER',
            'FIELD_NAME' => MobPhones::FIELD,
            'USER_TYPE_ID' => 'string',
            'XML_ID' => MobPhones::FIELD,
            'SORT' => 535,
            'MULTIPLE' => 'Y',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'N',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => [
                'DEFAULT_VALUE' => '',
                'SIZE' => 40,
                'ROWS' => 1,
                'MIN_LENGTH' => 0,
                'MAX_LENGTH' => 40,
                'REGEXP' => '',
            ],
            'EDIT_FORM_LABEL' => $labels,
            'LIST_COLUMN_LABEL' => $labels,
            'LIST_FILTER_LABEL' => $labels,
            'HELP_MESSAGE' => $help,
        ]);
        if (!$added) {
            throw new RuntimeException(MobPhones::FIELD . ' was not created. ' . $this->lastError());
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