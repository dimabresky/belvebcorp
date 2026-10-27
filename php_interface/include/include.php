<?php

use Bitrix\Main\Loader;

$constants = __DIR__ . '/constants.php';
if (is_file($constants)) {
    require_once $constants;
}

require_once __DIR__ . '/functions.php';

Loader::registerAutoLoadClasses(null, [
    'Belveb\AjaxAccessEvents' => '/local/php_interface/include/classes/AjaxAccessEvents.php',
    'Belveb\ResourcesCatalogSeeder' => '/local/php_interface/include/classes/ResourcesCatalogSeeder.php',
    'Belveb\ResourcesFavorites' => '/local/php_interface/include/classes/ResourcesFavorites.php',
    'Belveb\ResourcesIblockInstaller' => '/local/php_interface/include/classes/ResourcesIblockInstaller.php',
    'Belveb\ResourcesSearch' => '/local/php_interface/include/classes/ResourcesSearch.php',
]);

$events = __DIR__ . '/events.php';
if (is_file($events)) {
    require_once $events;
}
