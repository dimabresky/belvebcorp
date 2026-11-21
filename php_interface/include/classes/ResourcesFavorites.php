<?php

namespace Belveb;

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Loader;
use RuntimeException;

/**
 * Stores resource stars in a multiple user field bound to iblock elements.
 * The value belongs to the current user only.
 */
final class ResourcesFavorites
{
    public const FIELD = 'UF_FAV_RESOURCES';

    private const IBLOCK_CODE = 'belveb_resources';

    private const LIMIT = 200;

    /**
     * Creates the user field when the resources iblock is installed.
     * A second run keeps saved ids and only fixes the iblock binding.
     */
    public static function ensureField(int $iblockId): void
    {
        if ($iblockId <= 0 || !Loader::includeModule('iblock')) {
            throw new RuntimeException('Resources iblock is required for ' . self::FIELD);
        }

        Loc::loadMessages(__FILE__);
        $userField = new \CUserTypeEntity();
        $found = $userField->GetList([], [
            'ENTITY_ID' => 'USER',
            'FIELD_NAME' => self::FIELD,
        ])->Fetch();

        if (is_array($found)) {
            $type = (string) ($found['USER_TYPE_ID'] ?? '');
            $multiple = (string) ($found['MULTIPLE'] ?? '');
            if ($type !== 'iblock_element' || $multiple !== 'Y') {
                throw new RuntimeException(self::FIELD . ' exists but is not a multiple element link');
            }

            $settings = is_array($found['SETTINGS'] ?? null) ? $found['SETTINGS'] : [];
            if ((int) ($settings['IBLOCK_ID'] ?? 0) === $iblockId) {
                return;
            }

            $updated = $userField->Update((int) $found['ID'], [
                'SETTINGS' => self::fieldSettings($iblockId),
            ]);
            if (!$updated) {
                throw new RuntimeException(self::FIELD . ' was not updated. ' . self::applicationError());
            }

            return;
        }

        $label = self::phrase('BELVEB_RESOURCES_UF_FAV');
        $labels = ['ru' => $label];
        $added = $userField->Add([
            'ENTITY_ID' => 'USER',
            'FIELD_NAME' => self::FIELD,
            'USER_TYPE_ID' => 'iblock_element',
            'XML_ID' => self::FIELD,
            'SORT' => 500,
            'MULTIPLE' => 'Y',
            'MANDATORY' => 'N',
            'SHOW_FILTER' => 'N',
            'SHOW_IN_LIST' => 'Y',
            'EDIT_IN_LIST' => 'Y',
            'IS_SEARCHABLE' => 'N',
            'SETTINGS' => self::fieldSettings($iblockId),
            'HELP_MESSAGE' => ['ru' => self::phrase('BELVEB_RESOURCES_UF_FAV_HELP')],
            'EDIT_FORM_LABEL' => $labels,
            'LIST_COLUMN_LABEL' => $labels,
            'LIST_FILTER_LABEL' => $labels,
        ]);
        if (!$added) {
            throw new RuntimeException(self::FIELD . ' was not created. ' . self::applicationError());
        }
    }

    /**
     * @return list<int>
     */
    public static function ids(): array
    {
        global $USER, $USER_FIELD_MANAGER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true || !is_object($USER_FIELD_MANAGER)) {
            return [];
        }

        $userId = (int) $USER->GetID();
        if ($userId <= 0 || self::fieldRow() === null) {
            return [];
        }

        $fields = $USER_FIELD_MANAGER->GetUserFields('USER', $userId);
        $value = $fields[self::FIELD]['VALUE'] ?? null;
        // UF_FAV_RESOURCES is multiple, so Bitrix stores a list of element ids.
        // One saved id can still arrive as a single number.
        if (!is_array($value)) {
            $value = self::oneId($value);
        }

        $ids = [];
        foreach ($value as $item) {
            $id = (int) $item;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * Adds the element to the current user's field, or removes it when it is already there.
     *
     * @return 'added'|'removed'|'missing'|'invalid'|'limit'|'unavailable'|'failed'
     */
    public static function toggleCurrent(int $elementId): string
    {
        global $USER, $USER_FIELD_MANAGER, $APPLICATION;

        if (!is_object($USER) || $USER->IsAuthorized() !== true || !is_object($USER_FIELD_MANAGER)) {
            return 'unavailable';
        }

        $userId = (int) $USER->GetID();
        if ($userId <= 0 || $elementId <= 0 || self::fieldRow() === null) {
            return $elementId <= 0 ? 'invalid' : 'unavailable';
        }

        $current = self::ids();
        $favorite = in_array($elementId, $current, true);
        // BREAKING: a saved id can be removed after the element is inactive or gone.
        // Read access is checked only when the id is not in the field yet, so a stale id does not stay in the limit.
        if (!$favorite && !self::elementIsReadable($elementId)) {
            return 'missing';
        }
        if (!$favorite && count($current) >= self::LIMIT) {
            return 'limit';
        }

        $next = [];
        foreach ($current as $id) {
            if ($id !== $elementId) {
                $next[] = $id;
            }
        }
        if (!$favorite) {
            $next[] = $elementId;
        }

        $payload = [self::FIELD => $next];
        if (!$USER_FIELD_MANAGER->CheckFields('USER', $userId, $payload)) {
            if (is_object($APPLICATION)) {
                $APPLICATION->ResetException();
            }

            return 'failed';
        }

        $updated = $USER_FIELD_MANAGER->Update('USER', $userId, $payload);
        if ($updated !== true) {
            return 'failed';
        }

        return $favorite ? 'removed' : 'added';
    }

    /**
     * A multiple field is a list. One stored element id is that list with a single item.
     *
     * @param mixed $value
     * @return list<int>
     */
    private static function oneId($value): array
    {
        if (is_int($value) && $value > 0) {
            return [$value];
        }
        if (is_string($value) && preg_match('/^[1-9][0-9]{0,9}$/', $value) === 1) {
            return [(int) $value];
        }

        return [];
    }

    /**
     * @return array<string, int|string>
     */
    private static function fieldSettings(int $iblockId): array
    {
        return [
            'DISPLAY' => 'LIST',
            'LIST_HEIGHT' => 5,
            'IBLOCK_ID' => $iblockId,
            'DEFAULT_VALUE' => '',
            'ACTIVE_FILTER' => 'Y',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function fieldRow(): ?array
    {
        static $loaded = false;
        static $field = null;

        if ($loaded) {
            return $field;
        }

        $loaded = true;
        $row = (new \CUserTypeEntity())->GetList([], [
            'ENTITY_ID' => 'USER',
            'FIELD_NAME' => self::FIELD,
        ])->Fetch();
        $field = is_array($row) ? $row : null;

        return $field;
    }

    private static function elementIsReadable(int $elementId): bool
    {
        if (!Loader::includeModule('iblock')) {
            return false;
        }

        $iblock = IblockTable::getList([
            'filter' => ['=CODE' => self::IBLOCK_CODE],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($iblock)) {
            return false;
        }

        $row = \CIBlockElement::GetList(
            [],
            [
                'ID' => $elementId,
                'IBLOCK_ID' => (int) $iblock['ID'],
                'IBLOCK_LID' => SITE_ID,
                'ACTIVE' => 'Y',
                'CHECK_PERMISSIONS' => 'Y',
            ],
            false,
            ['nTopCount' => 1],
            ['ID']
        )->Fetch();

        return is_array($row) && (int) ($row['ID'] ?? 0) === $elementId;
    }

    private static function phrase(string $code): string
    {
        $message = Loc::getMessage($code);
        if (!is_string($message) || $message === '') {
            throw new RuntimeException('Missing phrase ' . $code);
        }

        return $message;
    }

    private static function applicationError(): string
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
