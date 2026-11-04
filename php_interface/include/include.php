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
    'Belveb\Booking\RoomListService' => '/local/php_interface/include/classes/Booking/RoomListService.php',
    'Belveb\Booking\RoomTypeTable' => '/local/php_interface/include/classes/Booking/RoomTypeTable.php',
    'Belveb\CharityCatalogSeeder' => '/local/php_interface/include/classes/CharityCatalogSeeder.php',
    'Belveb\CharityIblockInstaller' => '/local/php_interface/include/classes/CharityIblockInstaller.php',
    'Belveb\ResourcesCatalogSeeder' => '/local/php_interface/include/classes/ResourcesCatalogSeeder.php',
    'Belveb\ResourcesFavorites' => '/local/php_interface/include/classes/ResourcesFavorites.php',
    'Belveb\ResourcesIblockInstaller' => '/local/php_interface/include/classes/ResourcesIblockInstaller.php',
    'Belveb\ResourcesSearch' => '/local/php_interface/include/classes/ResourcesSearch.php',
]);

$events = __DIR__ . '/events.php';
if (is_file($events)) {
    require_once $events;
}
