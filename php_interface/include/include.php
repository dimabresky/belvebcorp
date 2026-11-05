<?php

use Bitrix\Main\Loader;

require_once __DIR__ . '/functions.php';

$constants = __DIR__ . '/constants.php';
if (is_file($constants)) {
    require_once $constants;
}

Loader::registerAutoLoadClasses(null, [
    'Belveb\AjaxAccessEvents' => '/local/php_interface/include/classes/AjaxAccessEvents.php',
    'Belveb\AssociationsCatalogSeeder' => '/local/php_interface/include/classes/AssociationsCatalogSeeder.php',
    'Belveb\AssociationsIblockInstaller' => '/local/php_interface/include/classes/AssociationsIblockInstaller.php',
    'Belveb\Booking\AmenityTable' => '/local/php_interface/include/classes/Booking/AmenityTable.php',
    'Belveb\Booking\Domain\AcceptedDraft' => '/local/php_interface/include/classes/Booking/Domain/AcceptedDraft.php',
    'Belveb\Booking\Domain\Amenity' => '/local/php_interface/include/classes/Booking/Domain/Amenity.php',
    'Belveb\Booking\Domain\Booking' => '/local/php_interface/include/classes/Booking/Domain/Booking.php',
    'Belveb\Booking\Domain\BookingDraft' => '/local/php_interface/include/classes/Booking/Domain/BookingDraft.php',
    'Belveb\Booking\Domain\CalendarDate' => '/local/php_interface/include/classes/Booking/Domain/CalendarDate.php',
    'Belveb\Booking\Domain\ClearRange' => '/local/php_interface/include/classes/Booking/Domain/ClearRange.php',
    'Belveb\Booking\Domain\Clock' => '/local/php_interface/include/classes/Booking/Domain/Clock.php',
    'Belveb\Booking\Domain\EveryDayCalendar' => '/local/php_interface/include/classes/Booking/Domain/EveryDayCalendar.php',
    'Belveb\Booking\Domain\FixedClock' => '/local/php_interface/include/classes/Booking/Domain/FixedClock.php',
    'Belveb\Booking\Domain\Grid' => '/local/php_interface/include/classes/Booking/Domain/Grid.php',
    'Belveb\Booking\Domain\MinuteOfDay' => '/local/php_interface/include/classes/Booking/Domain/MinuteOfDay.php',
    'Belveb\Booking\Domain\NearestFree' => '/local/php_interface/include/classes/Booking/Domain/NearestFree.php',
    'Belveb\Booking\Domain\NoBooking' => '/local/php_interface/include/classes/Booking/Domain/NoBooking.php',
    'Belveb\Booking\Domain\NoFreeSlot' => '/local/php_interface/include/classes/Booking/Domain/NoFreeSlot.php',
    'Belveb\Booking\Domain\Nobody' => '/local/php_interface/include/classes/Booking/Domain/Nobody.php',
    'Belveb\Booking\Domain\Occurrence' => '/local/php_interface/include/classes/Booking/Domain/Occurrence.php',
    'Belveb\Booking\Domain\ParticipantList' => '/local/php_interface/include/classes/Booking/Domain/ParticipantList.php',
    'Belveb\Booking\Domain\Person' => '/local/php_interface/include/classes/Booking/Domain/Person.php',
    'Belveb\Booking\Domain\RejectedDraft' => '/local/php_interface/include/classes/Booking/Domain/RejectedDraft.php',
    'Belveb\Booking\Domain\Room' => '/local/php_interface/include/classes/Booking/Domain/Room.php',
    'Belveb\Booking\Domain\RoomFilter' => '/local/php_interface/include/classes/Booking/Domain/RoomFilter.php',
    'Belveb\Booking\Domain\SeriesRule' => '/local/php_interface/include/classes/Booking/Domain/SeriesRule.php',
    'Belveb\Booking\Domain\Slot' => '/local/php_interface/include/classes/Booking/Domain/Slot.php',
    'Belveb\Booking\Domain\SystemClock' => '/local/php_interface/include/classes/Booking/Domain/SystemClock.php',
    'Belveb\Booking\Domain\TimeRange' => '/local/php_interface/include/classes/Booking/Domain/TimeRange.php',
    'Belveb\Booking\Domain\Timeline' => '/local/php_interface/include/classes/Booking/Domain/Timeline.php',
    'Belveb\Booking\Domain\WorkCalendar' => '/local/php_interface/include/classes/Booking/Domain/WorkCalendar.php',
    'Belveb\Booking\IblockCatalog' => '/local/php_interface/include/classes/Booking/IblockCatalog.php',
    'Belveb\Booking\RoomListService' => '/local/php_interface/include/classes/Booking/RoomListService.php',
    'Belveb\Booking\RoomTypeTable' => '/local/php_interface/include/classes/Booking/RoomTypeTable.php',
    'Belveb\Booking\Service\BookingDesk' => '/local/php_interface/include/classes/Booking/BookingDesk.php',
    'Belveb\Booking\View\PageState' => '/local/php_interface/include/classes/Booking/PageState.php',
    'Belveb\Booking\View\ScreenData' => '/local/php_interface/include/classes/Booking/ScreenData.php',
    'Belveb\CharityCatalogSeeder' => '/local/php_interface/include/classes/CharityCatalogSeeder.php',
    'Belveb\CharityIblockInstaller' => '/local/php_interface/include/classes/CharityIblockInstaller.php',
    'Belveb\Landing\FieldBuilder' => '/local/php_interface/include/classes/Landing/FieldBuilder.php',
    'Belveb\Landing\Form' => '/local/php_interface/include/classes/Landing/Form.php',
    'Belveb\Landing\Parameters' => '/local/php_interface/include/classes/Landing/Parameters.php',
    'Belveb\Landing\Payload' => '/local/php_interface/include/classes/Landing/Payload.php',
    'Belveb\Landing\Values' => '/local/php_interface/include/classes/Landing/Values.php',
    'Belveb\ResourcesCatalogSeeder' => '/local/php_interface/include/classes/ResourcesCatalogSeeder.php',
    'Belveb\ResourcesFavorites' => '/local/php_interface/include/classes/ResourcesFavorites.php',
    'Belveb\ResourcesIblockInstaller' => '/local/php_interface/include/classes/ResourcesIblockInstaller.php',
    'Belveb\ResourcesSearch' => '/local/php_interface/include/classes/ResourcesSearch.php',
    'Belveb\RichText' => '/local/php_interface/include/classes/RichText.php',
]);

$events = __DIR__ . '/events.php';
if (is_file($events)) {
    require_once $events;
}
