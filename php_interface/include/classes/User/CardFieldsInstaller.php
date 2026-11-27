<?php

namespace Belveb\User;

use Bitrix\Main\Localization\Loc;
use RuntimeException;

Loc::loadLanguageFile(__FILE__, 'ru');

/**
 * User fields the profile card and the employee directory read.
 * A second run leaves an existing field as an admin saved it.
 */
final class CardFieldsInstaller
{
    /**
     * @return array{created: list<string>}
     */
    public function install(): array
    {
        $created = [];
        foreach ($this->fields() as $field) {
            if ($this->ensure($field)) {
                $created[] = $field['FIELD_NAME'];
            }
        }

        return ['created' => $created];
    }

    /**
     * @param array<string, mixed> $field
     */
    private function ensure(array $field): bool
    {
        $userField = new \CUserTypeEntity();
        $found = $userField->GetList([], [
            'ENTITY_ID' => 'USER',
            'FIELD_NAME' => $field['FIELD_NAME'],
        ])->Fetch();
        if (is_array($found)) {
            return false;
        }

        $added = $userField->Add($field);
        if (!$added) {
            throw new RuntimeException($field['FIELD_NAME'] . ' was not created. ' . $this->lastError());
        }

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fields(): array
    {
        return [
            $this->field('UF_TABEL_NUM', 'string', 'BELVEB_USER_UF_TABEL_NUM', 520, $this->stringSettings(40)),
            $this->field('UF_INNER_PHONE', 'string', 'BELVEB_USER_UF_INNER_PHONE', 530, $this->stringSettings(40)),
            $this->field('UF_ADDRESS', 'string', 'BELVEB_USER_UF_ADDRESS', 540, $this->stringSettings(255)),
            $this->field('UF_BOSS_ID', $this->bossType(), 'BELVEB_USER_UF_BOSS_ID', 550, $this->integerSettings()),
            $this->field('UF_JOB_INSTRUCTION', 'integer', 'BELVEB_USER_UF_JOB_INSTRUCTION', 560, $this->integerSettings()),
            $this->field('UF_DEPARTMENT', 'integer', 'BELVEB_USER_UF_DEPARTMENT', 570, $this->integerSettings()),
        ];
    }

    private function bossType(): string
    {
        $types = $GLOBALS['USER_FIELD_MANAGER']->GetUserType();

        return isset($types['employee']) ? 'employee' : 'integer';
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    private function field(string $name, string $type, string $labelCode, int $sort, array $settings): array
    {
        $labels = ['ru' => $this->phrase($labelCode)];

        return [
            'ENTITY_ID' => 'USER',
            'FIELD_NAME' => $name,
            'USER_TYPE_ID' => $type,
            'XML_ID' => $name,
            'SORT' => $sort,
            'MULTIPLE' => 'N',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'N',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => $settings,
            'EDIT_FORM_LABEL' => $labels,
            'LIST_COLUMN_LABEL' => $labels,
            'LIST_FILTER_LABEL' => $labels,
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function stringSettings(int $max): array
    {
        return [
            'DEFAULT_VALUE' => '',
            'SIZE' => 40,
            'ROWS' => 1,
            'MIN_LENGTH' => 0,
            'MAX_LENGTH' => $max,
            'REGEXP' => '',
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function integerSettings(): array
    {
        return [
            'DEFAULT_VALUE' => '',
            'SIZE' => 20,
            'MIN_VALUE' => 0,
            'MAX_VALUE' => 0,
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
