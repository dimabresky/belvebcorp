<?php

namespace Belveb\Booking\Install;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the booking iblock type, room catalog, and booking catalog.
 */
final class IblockInstaller
{
    private const TYPE_ID = 'belveb_booking';

    public function install(): void
    {
        Loc::loadMessages(__FILE__);
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $this->installType();
        $roomsId = $this->installRooms();
        $this->installBookings($roomsId);
    }

    public function uninstall(bool $keepData): void
    {
        if ($keepData || !Loader::includeModule('iblock')) {
            return;
        }

        $this->deleteIblock('belveb_bookings');
        $this->deleteIblock('belveb_booking_rooms');
        $this->deleteType();
    }

    private function installType(): void
    {
        $found = \CIBlockType::GetByID(self::TYPE_ID)->Fetch();
        if (is_array($found)) {
            return;
        }

        $type = new \CIBlockType();
        $added = $type->Add([
            'ID' => self::TYPE_ID,
            'SECTIONS' => 'N',
            'IN_RSS' => 'N',
            'SORT' => 500,
            'LANG' => [
                'ru' => [
                    'NAME' => $this->phrase('BELVEB_BOOKING_IBLOCK_TYPE_NAME'),
                    'SECTION_NAME' => $this->phrase('BELVEB_BOOKING_IBLOCK_TYPE_SECTION'),
                    'ELEMENT_NAME' => $this->phrase('BELVEB_BOOKING_IBLOCK_TYPE_ELEMENT'),
                ],
                'en' => [
                    'NAME' => 'Booking',
                    'SECTION_NAME' => 'Sections',
                    'ELEMENT_NAME' => 'Element',
                ],
            ],
        ]);
        if (!$added) {
            throw new RuntimeException('Iblock type was not created. ' . $type->LAST_ERROR);
        }

        $this->clearTypeCache();
    }

    private function installRooms(): int
    {
        $id = $this->iblock(
            'belveb_booking_rooms',
            'bookingRooms',
            $this->phrase('BELVEB_BOOKING_IBLOCK_ROOMS'),
            '#SITE_DIR#booking/#CODE#/',
            100
        );
        $this->ensureProperty($id, $this->stringProperty('LABEL', $this->phrase('BELVEB_BOOKING_PROP_LABEL'), true, 100));
        $this->ensureProperty($id, $this->numberProperty('FLOOR', $this->phrase('BELVEB_BOOKING_PROP_FLOOR'), true, 200));
        $this->ensureProperty($id, $this->numberProperty('CAPACITY', $this->phrase('BELVEB_BOOKING_PROP_CAPACITY'), true, 300));
        $this->ensureProperty($id, $this->directoryProperty(
            'TYPE',
            $this->phrase('BELVEB_BOOKING_PROP_TYPE'),
            'belveb_booking_room_type',
            true,
            false,
            400
        ));
        $this->ensureProperty($id, $this->directoryProperty(
            'AMENITIES',
            $this->phrase('BELVEB_BOOKING_PROP_AMENITIES'),
            'belveb_booking_amenity',
            false,
            true,
            500
        ));
        $this->ensureProperty($id, $this->stringProperty('WORK_FROM', $this->phrase('BELVEB_BOOKING_PROP_WORK_FROM'), false, 600));
        $this->ensureProperty($id, $this->stringProperty('WORK_TO', $this->phrase('BELVEB_BOOKING_PROP_WORK_TO'), false, 700));
        $this->ensureProperty($id, $this->numberProperty('SLOT_STEP', $this->phrase('BELVEB_BOOKING_PROP_SLOT_STEP'), false, 800));

        return $id;
    }

    private function installBookings(int $roomsId): void
    {
        $id = $this->iblock('belveb_bookings', 'bookings', $this->phrase('BELVEB_BOOKING_IBLOCK_BOOKINGS'), '', 200);
        $this->ensureProperty($id, $this->elementProperty('ROOM', $this->phrase('BELVEB_BOOKING_PROP_ROOM'), $roomsId, true, false, 100));
        $this->ensureProperty($id, $this->userProperty('ORGANIZER', $this->phrase('BELVEB_BOOKING_PROP_ORGANIZER'), true, false, 200));
        $this->ensureProperty($id, $this->userProperty('PARTICIPANTS', $this->phrase('BELVEB_BOOKING_PROP_PARTICIPANTS'), false, true, 300));
        $this->ensureProperty($id, $this->dateTimeProperty('DATE_FROM', $this->phrase('BELVEB_BOOKING_PROP_DATE_FROM'), true, 400));
        $this->ensureProperty($id, $this->dateTimeProperty('DATE_TO', $this->phrase('BELVEB_BOOKING_PROP_DATE_TO'), true, 500));
        $this->ensureProperty($id, $this->listProperty('STATUS', $this->phrase('BELVEB_BOOKING_PROP_STATUS'), true, 600, [
            ['XML_ID' => 'booked', 'VALUE' => $this->phrase('BELVEB_BOOKING_STATUS_BOOKED'), 'DEF' => 'Y', 'SORT' => 100],
            ['XML_ID' => 'completed', 'VALUE' => $this->phrase('BELVEB_BOOKING_STATUS_COMPLETED'), 'DEF' => 'N', 'SORT' => 200],
            ['XML_ID' => 'cancelled', 'VALUE' => $this->phrase('BELVEB_BOOKING_STATUS_CANCELLED'), 'DEF' => 'N', 'SORT' => 300],
        ]));
        $this->ensureProperty($id, $this->listProperty('REPEAT', $this->phrase('BELVEB_BOOKING_PROP_REPEAT'), false, 700, [
            ['XML_ID' => 'none', 'VALUE' => $this->phrase('BELVEB_BOOKING_REPEAT_NONE'), 'DEF' => 'Y', 'SORT' => 100],
            ['XML_ID' => 'daily', 'VALUE' => $this->phrase('BELVEB_BOOKING_REPEAT_DAILY'), 'DEF' => 'N', 'SORT' => 200],
            ['XML_ID' => 'weekly', 'VALUE' => $this->phrase('BELVEB_BOOKING_REPEAT_WEEKLY'), 'DEF' => 'N', 'SORT' => 300],
            ['XML_ID' => 'monthly', 'VALUE' => $this->phrase('BELVEB_BOOKING_REPEAT_MONTHLY'), 'DEF' => 'N', 'SORT' => 400],
        ]));
        $this->ensureProperty($id, $this->dateProperty('REPEAT_FROM', $this->phrase('BELVEB_BOOKING_PROP_REPEAT_FROM'), 800));
        $this->ensureProperty($id, $this->dateProperty('REPEAT_UNTIL', $this->phrase('BELVEB_BOOKING_PROP_REPEAT_UNTIL'), 900));
        $this->ensureProperty($id, $this->elementProperty('SERIES', $this->phrase('BELVEB_BOOKING_PROP_SERIES'), $id, false, false, 1000));
        $this->ensureProperty($id, $this->elementProperty('SOURCE', $this->phrase('BELVEB_BOOKING_PROP_SOURCE'), $id, false, false, 1100));
        $this->ensureProperty($id, $this->dateTimeProperty('CANCELLED_AT', $this->phrase('BELVEB_BOOKING_PROP_CANCELLED_AT'), false, 1200));
        $this->ensureProperty($id, $this->userProperty('CANCELLED_BY', $this->phrase('BELVEB_BOOKING_PROP_CANCELLED_BY'), false, false, 1300));
    }

    private function iblock(string $code, string $apiCode, string $name, string $detailUrl, int $sort): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => self::TYPE_ID,
            'CODE' => $code,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (is_array($found)) {
            return (int) $found['ID'];
        }

        $iblock = new \CIBlock();
        $sites = $this->sites();
        $id = $iblock->Add([
            'ACTIVE' => 'Y',
            'NAME' => $name,
            'CODE' => $code,
            'API_CODE' => $apiCode,
            'IBLOCK_TYPE_ID' => self::TYPE_ID,
            'LID' => $sites,
            'SITE_ID' => $sites,
            'SORT' => $sort,
            'GROUP_ID' => ['2' => 'R', '1' => 'W'],
            'RIGHTS_MODE' => 'S',
            'VERSION' => 2,
            'INDEX_ELEMENT' => 'N',
            'INDEX_SECTION' => 'N',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'LIST_PAGE_URL' => '',
            'DETAIL_PAGE_URL' => $detailUrl,
            'SECTION_PAGE_URL' => '',
        ]);
        if (!$id) {
            throw new RuntimeException($code . ' was not created. ' . $this->lastError($iblock->LAST_ERROR));
        }

        return (int) $id;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function ensureProperty(int $iblockId, array $fields): void
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $fields['CODE'],
        ])->Fetch();
        if (is_array($found)) {
            return;
        }

        $fields['IBLOCK_ID'] = $iblockId;
        $property = new \CIBlockProperty();
        $id = $property->Add($fields);
        if (!$id) {
            throw new RuntimeException($fields['CODE'] . ' was not created. ' . $property->LAST_ERROR);
        }
    }

    private function deleteIblock(string $code): void
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => self::TYPE_ID,
            'CODE' => $code,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            return;
        }

        if (!\CIBlock::Delete((int) $found['ID'])) {
            throw new RuntimeException($code . ' was not deleted');
        }
    }

    private function deleteType(): void
    {
        $found = \CIBlockType::GetByID(self::TYPE_ID)->Fetch();
        if (!is_array($found)) {
            return;
        }

        if (!\CIBlockType::Delete(self::TYPE_ID)) {
            throw new RuntimeException('Iblock type was not deleted');
        }
    }

    /**
     * @return list<string>
     */
    private function sites(): array
    {
        $sites = [];
        $by = 'SORT';
        $order = 'ASC';
        $result = \CSite::GetList($by, $order, ['ACTIVE' => 'Y']);
        while ($site = $result->Fetch()) {
            if (!empty($site['LID'])) {
                $sites[] = (string) $site['LID'];
            }
        }

        if ($sites === [] && defined('SITE_ID') && SITE_ID !== '') {
            $sites[] = SITE_ID;
        }
        if ($sites === []) {
            throw new RuntimeException('No active site for the booking iblock');
        }

        return $sites;
    }

    private function clearTypeCache(): void
    {
        if (class_exists(\Bitrix\Iblock\IblockTypeTable::class)
            && method_exists(\Bitrix\Iblock\IblockTypeTable::class, 'cleanCache')
        ) {
            \Bitrix\Iblock\IblockTypeTable::cleanCache();
        }
    }

    private function phrase(string $code): string
    {
        return (string) Loc::getMessage($code);
    }

    private function lastError(string $error): string
    {
        global $APPLICATION;
        $exception = is_object($APPLICATION) ? $APPLICATION->GetException() : null;
        $extra = is_object($exception) ? $exception->GetString() : '';

        return trim($error . ' ' . $extra);
    }

    /**
     * @return array<string, mixed>
     */
    private function stringProperty(string $code, string $name, bool $required, int $sort): array
    {
        return [
            'NAME' => $name,
            'CODE' => $code,
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => $required ? 'Y' : 'N',
            'MULTIPLE' => 'N',
            'SORT' => $sort,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function numberProperty(string $code, string $name, bool $required, int $sort): array
    {
        return [
            'NAME' => $name,
            'CODE' => $code,
            'PROPERTY_TYPE' => 'N',
            'IS_REQUIRED' => $required ? 'Y' : 'N',
            'MULTIPLE' => 'N',
            'SORT' => $sort,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function directoryProperty(
        string $code,
        string $name,
        string $table,
        bool $required,
        bool $multiple,
        int $sort
    ): array {
        return [
            'NAME' => $name,
            'CODE' => $code,
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'directory',
            'USER_TYPE_SETTINGS' => ['TABLE_NAME' => $table],
            'IS_REQUIRED' => $required ? 'Y' : 'N',
            'MULTIPLE' => $multiple ? 'Y' : 'N',
            'FILTRABLE' => 'Y',
            'SORT' => $sort,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function userProperty(string $code, string $name, bool $required, bool $multiple, int $sort): array
    {
        return [
            'NAME' => $name,
            'CODE' => $code,
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'UserID',
            'IS_REQUIRED' => $required ? 'Y' : 'N',
            'MULTIPLE' => $multiple ? 'Y' : 'N',
            'FILTRABLE' => 'Y',
            'SORT' => $sort,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dateTimeProperty(string $code, string $name, bool $required, int $sort): array
    {
        return [
            'NAME' => $name,
            'CODE' => $code,
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'DateTime',
            'IS_REQUIRED' => $required ? 'Y' : 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'Y',
            'SORT' => $sort,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dateProperty(string $code, string $name, int $sort): array
    {
        return [
            'NAME' => $name,
            'CODE' => $code,
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'Date',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'SORT' => $sort,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function elementProperty(
        string $code,
        string $name,
        int $linkIblockId,
        bool $required,
        bool $multiple,
        int $sort
    ): array {
        return [
            'NAME' => $name,
            'CODE' => $code,
            'PROPERTY_TYPE' => 'E',
            'LINK_IBLOCK_ID' => $linkIblockId,
            'IS_REQUIRED' => $required ? 'Y' : 'N',
            'MULTIPLE' => $multiple ? 'Y' : 'N',
            'FILTRABLE' => 'Y',
            'SORT' => $sort,
        ];
    }

    /**
     * @param list<array<string, mixed>> $values
     * @return array<string, mixed>
     */
    private function listProperty(string $code, string $name, bool $required, int $sort, array $values): array
    {
        return [
            'NAME' => $name,
            'CODE' => $code,
            'PROPERTY_TYPE' => 'L',
            'LIST_TYPE' => 'L',
            'IS_REQUIRED' => $required ? 'Y' : 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'Y',
            'SORT' => $sort,
            'VALUES' => $values,
        ];
    }
}
