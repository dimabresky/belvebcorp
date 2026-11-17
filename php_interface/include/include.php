<?php

use Bitrix\Main\Loader;

require_once __DIR__ . '/functions.php';

$constants = __DIR__ . '/constants.php';
if (is_file($constants)) {
    require_once $constants;
}

Loader::registerAutoLoadClasses(null, [
    'Belveb\Absence\AbsenceException' => '/local/php_interface/include/classes/Absence/AbsenceException.php',
    'Belveb\Absence\AbsenceService' => '/local/php_interface/include/classes/Absence/AbsenceService.php',
    'Belveb\Absence\AbsenceTable' => '/local/php_interface/include/classes/Absence/AbsenceTable.php',
    'Belveb\Absence\Absent' => '/local/php_interface/include/classes/Absence/Absent.php',
    'Belveb\Absence\Enums' => '/local/php_interface/include/classes/Absence/Enums.php',
    'Belveb\AbsenceInstaller' => '/local/php_interface/include/classes/AbsenceInstaller.php',
    'Belveb\AjaxAccessEvents' => '/local/php_interface/include/classes/AjaxAccessEvents.php',
    'Belveb\AssociationsCatalogSeeder' => '/local/php_interface/include/classes/AssociationsCatalogSeeder.php',
    'Belveb\AssociationsIblockInstaller' => '/local/php_interface/include/classes/AssociationsIblockInstaller.php',
    'Belveb\Birthday\BirthdayInstaller' => '/local/php_interface/include/classes/Birthday/BirthdayInstaller.php',
    'Belveb\Birthday\Card' => '/local/php_interface/include/classes/Birthday/Card.php',
    'Belveb\Birthday\Birthdays' => '/local/php_interface/include/classes/Birthday/Birthdays.php',
    'Belveb\Birthday\Calendar' => '/local/php_interface/include/classes/Birthday/Calendar.php',
    'Belveb\Birthday\CongratException' => '/local/php_interface/include/classes/Birthday/CongratException.php',
    'Belveb\Birthday\CongratTable' => '/local/php_interface/include/classes/Birthday/CongratTable.php',
    'Belveb\Birthday\Congratulations' => '/local/php_interface/include/classes/Birthday/Congratulations.php',
    'Belveb\Birthday\Presets' => '/local/php_interface/include/classes/Birthday/Presets.php',
    'Belveb\Birthday\Stickers' => '/local/php_interface/include/classes/Birthday/Stickers.php',
    'Belveb\Booking\AmenityTable' => '/local/php_interface/include/classes/Booking/AmenityTable.php',
    'Belveb\Booking\BookingService' => '/local/php_interface/include/classes/Booking/BookingService.php',
    'Belveb\Booking\ReportXlsx' => '/local/php_interface/include/classes/Booking/ReportXlsx.php',
    'Belveb\Booking\RoomTypeTable' => '/local/php_interface/include/classes/Booking/RoomTypeTable.php',
    'Belveb\CharityCatalogSeeder' => '/local/php_interface/include/classes/CharityCatalogSeeder.php',
    'Belveb\DiscountCatalogSeeder' => '/local/php_interface/include/classes/DiscountCatalogSeeder.php',
    'Belveb\DiscountIblockInstaller' => '/local/php_interface/include/classes/DiscountIblockInstaller.php',
    'Belveb\LeisureCatalogSeeder' => '/local/php_interface/include/classes/LeisureCatalogSeeder.php',
    'Belveb\LeisureDates' => '/local/php_interface/include/classes/LeisureDates.php',
    'Belveb\LeisureIblockInstaller' => '/local/php_interface/include/classes/LeisureIblockInstaller.php',
    'Belveb\CharityIblockInstaller' => '/local/php_interface/include/classes/CharityIblockInstaller.php',
    'Belveb\Doc\FileTable' => '/local/php_interface/include/classes/Doc/FileTable.php',
    'Belveb\Doc\FolderTable' => '/local/php_interface/include/classes/Doc/FolderTable.php',
    'Belveb\Doc\LibraryService' => '/local/php_interface/include/classes/Doc/LibraryService.php',
    'Belveb\DocLibraryInstaller' => '/local/php_interface/include/classes/DocLibraryInstaller.php',
    'Belveb\EdiCatalogSeeder' => '/local/php_interface/include/classes/EdiCatalogSeeder.php',
    'Belveb\IblockHtmlText' => '/local/php_interface/include/classes/IblockHtmlText.php',
    'Belveb\EdiIblockInstaller' => '/local/php_interface/include/classes/EdiIblockInstaller.php',
    'Belveb\Home\EventsSummary' => '/local/php_interface/include/classes/Home/EventsSummary.php',
    'Belveb\JobInstructionsCatalogSeeder' => '/local/php_interface/include/classes/JobInstructionsCatalogSeeder.php',
    'Belveb\JobInstructionsIblockInstaller' => '/local/php_interface/include/classes/JobInstructionsIblockInstaller.php',
    'Belveb\Landing\FieldBuilder' => '/local/php_interface/include/classes/Landing/FieldBuilder.php',
    'Belveb\Landing\Form' => '/local/php_interface/include/classes/Landing/Form.php',
    'Belveb\Landing\Parameters' => '/local/php_interface/include/classes/Landing/Parameters.php',
    'Belveb\Landing\Payload' => '/local/php_interface/include/classes/Landing/Payload.php',
    'Belveb\Landing\Values' => '/local/php_interface/include/classes/Landing/Values.php',
    'Belveb\News\Period' => '/local/php_interface/include/classes/News/Period.php',
    'Belveb\News\Views' => '/local/php_interface/include/classes/News/Views.php',
    'Belveb\News\ViewTable' => '/local/php_interface/include/classes/News/ViewTable.php',
    'Belveb\NewsCatalogSeeder' => '/local/php_interface/include/classes/NewsCatalogSeeder.php',
    'Belveb\NewsIblockInstaller' => '/local/php_interface/include/classes/NewsIblockInstaller.php',
    'Belveb\People\Employees' => '/local/php_interface/include/classes/People/Employees.php',
    'Belveb\People\Search' => '/local/php_interface/include/classes/People/Search.php',
    'Belveb\Profile\CoverException' => '/local/php_interface/include/classes/Profile/CoverException.php',
    'Belveb\Profile\CoverService' => '/local/php_interface/include/classes/Profile/CoverService.php',
    'Belveb\Profile\CoverThemeTable' => '/local/php_interface/include/classes/Profile/CoverThemeTable.php',
    'Belveb\Profile\CoverThemes' => '/local/php_interface/include/classes/Profile/CoverThemes.php',
    'Belveb\Profile\ImageException' => '/local/php_interface/include/classes/Profile/ImageException.php',
    'Belveb\Profile\ImageUpload' => '/local/php_interface/include/classes/Profile/ImageUpload.php',
    'Belveb\ProfileCoverInstaller' => '/local/php_interface/include/classes/ProfileCoverInstaller.php',
    'Belveb\ResourcesCatalogSeeder' => '/local/php_interface/include/classes/ResourcesCatalogSeeder.php',
    'Belveb\ResourcesFavorites' => '/local/php_interface/include/classes/ResourcesFavorites.php',
    'Belveb\ResourcesIblockInstaller' => '/local/php_interface/include/classes/ResourcesIblockInstaller.php',
    'Belveb\ResourcesSearch' => '/local/php_interface/include/classes/ResourcesSearch.php',
    'Belveb\RichText' => '/local/php_interface/include/classes/RichText.php',
    'Belveb\User\Avatar' => '/local/php_interface/include/classes/User/Avatar.php',
    'Belveb\User\AvatarColorInstaller' => '/local/php_interface/include/classes/User/AvatarColorInstaller.php',
    'Belveb\UserEvents' => '/local/php_interface/include/classes/UserEvents.php',
]);

$events = __DIR__ . '/events.php';
if (is_file($events)) {
    require_once $events;
}
