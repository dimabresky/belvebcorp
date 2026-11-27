<?php

use Bitrix\Main\EventManager;

AddEventHandler('main', 'OnProlog', ['Belveb\\AjaxAccessEvents', 'onProlog']);
AddEventHandler('main', 'OnProlog', ['Belveb\\Vacancies\\VacancyAdminEvents', 'onProlog']);
AddEventHandler('main', 'OnAfterUserAdd', ['Belveb\\UserEvents', 'onAfterUserAdd']);
AddEventHandler('main', 'OnBeforeUserUpdate', ['Belveb\\UserEvents', 'onBeforeUserUpdate']);
AddEventHandler('main', 'OnAfterUserAdd', ['Belveb\\Departments\\Employees', 'onUserChanged']);
AddEventHandler('main', 'OnAfterUserUpdate', ['Belveb\\Departments\\Employees', 'onUserChanged']);
AddEventHandler('main', 'OnAfterUserDelete', ['Belveb\\Departments\\Employees', 'onUserChanged']);
AddEventHandler('main', 'OnAfterUserAdd', ['Belveb\\Absence\\Board', 'onUserChanged']);
AddEventHandler('main', 'OnAfterUserUpdate', ['Belveb\\Absence\\Board', 'onUserChanged']);
AddEventHandler('main', 'OnAfterUserDelete', ['Belveb\\Absence\\Board', 'onUserChanged']);
AddEventHandler('main', 'OnAfterUserAdd', ['Belveb\\Welcome\\Board', 'onUserChanged']);
AddEventHandler('main', 'OnAfterUserUpdate', ['Belveb\\Welcome\\Board', 'onUserChanged']);
AddEventHandler('main', 'OnAfterUserDelete', ['Belveb\\Welcome\\Board', 'onUserChanged']);
AddEventHandler('main', 'OnBuildGlobalMenu', ['Belveb\\Notify\\NotifyAdminEvents', 'onBuildGlobalMenu']);
AddEventHandler('main', 'OnEventLogGetAuditTypes', ['Belveb\\Notify\\NotifyAdminEvents', 'onEventLogGetAuditTypes']);
AddEventHandler('main', 'OnBuildGlobalMenu', ['Belveb\\Awards\\AwardsAdminEvents', 'onBuildGlobalMenu']);
AddEventHandler('main', 'OnBuildGlobalMenu', ['Belveb\\Vacancies\\VacanciesAdminEvents', 'onBuildGlobalMenu']);
AddEventHandler('main', 'OnEventLogGetAuditTypes', ['Belveb\\Awards\\AwardsAdminEvents', 'onEventLogGetAuditTypes']);
AddEventHandler('main', 'OnBuildGlobalMenu', ['Belveb\\Absence\\AdminEvents', 'onBuildGlobalMenu']);
AddEventHandler('main', 'OnBeforeUserLogin', ['Belveb\\Auth\\Login', 'onBeforeUserLogin']);
AddEventHandler('main', 'OnBuildGlobalMenu', ['Belveb\\Auth\\AdminEvents', 'onBuildGlobalMenu']);
AddEventHandler('main', 'OnEventLogGetAuditTypes', ['Belveb\\Auth\\AdminEvents', 'onEventLogGetAuditTypes']);
AddEventHandler('main', 'OnEventLogGetAuditTypes', ['Belveb\\Absence\\AdminEvents', 'onEventLogGetAuditTypes']);
AddEventHandler('main', 'OnEventLogGetAuditTypes', ['Belveb\\Vacancies\\VacanciesAdminEvents', 'onEventLogGetAuditTypes']);
AddEventHandler('iblock', 'OnIBlockPropertyBuildList', ['Belveb\\Media\\GalleryPropertyType', 'getUserTypeDescription']);
AddEventHandler('iblock', 'OnIBlockPropertyBuildList', ['Belveb\\Media\\CounterPropertyType', 'getUserTypeDescription']);
AddEventHandler('iblock', 'OnIBlockPropertyBuildList', ['Belveb\\Canteen\\DishPropertyType', 'getUserTypeDescription']);
AddEventHandler('iblock', 'OnIBlockPropertyBuildList', ['Belveb\\Associations\\GroupPropertyType', 'getUserTypeDescription']);
AddEventHandler('iblock', 'OnBeforeIBlockElementUpdate', ['Belveb\\Associations\\GroupPropertyType', 'onBeforeUpdate']);
AddEventHandler('iblock', 'OnAfterIBlockElementUpdate', ['Belveb\\Associations\\GroupPropertyType', 'onAfterUpdate']);
AddEventHandler('iblock', 'OnBeforeIBlockElementDelete', ['Belveb\\Associations\\GroupPropertyType', 'onBeforeDelete']);
AddEventHandler('iblock', 'OnBeforeIBlockElementDelete', ['Belveb\\Media\\MediaEvents', 'onBeforeIBlockElementDelete']);
AddEventHandler('iblock', 'OnAfterIBlockElementDelete', ['Belveb\\Media\\MediaEvents', 'onAfterIBlockElementDelete']);
AddEventHandler('iblock', 'OnAfterIBlockElementUpdate', ['Belveb\\Media\\MediaEvents', 'onAfterIBlockElementUpdate']);
AddEventHandler('iblock', 'OnAfterIBlockElementAdd', ['Belveb\\Media\\MediaEvents', 'onAfterIBlockElementAdd']);
AddEventHandler('iblock', 'OnStartIBlockElementAdd', ['Belveb\\ResourcesIconEvents', 'onStartAdd']);
AddEventHandler('iblock', 'OnStartIBlockElementUpdate', ['Belveb\\ResourcesIconEvents', 'onStartUpdate']);
AddEventHandler('iblock', 'OnBeforeIBlockElementAdd', ['Belveb\\ResourcesIconEvents', 'onBeforeAdd']);
AddEventHandler('iblock', 'OnBeforeIBlockElementUpdate', ['Belveb\\ResourcesIconEvents', 'onBeforeUpdate']);
AddEventHandler('iblock', 'OnAfterIBlockElementAdd', ['Belveb\\ResourcesIconEvents', 'onAfterAdd']);
AddEventHandler('iblock', 'OnAfterIBlockElementUpdate', ['Belveb\\ResourcesIconEvents', 'onAfterUpdate']);
AddEventHandler('iblock', 'OnAfterIBlockElementAdd', ['Belveb\\Canteen\\MenuEvents', 'onAfterAdd']);
AddEventHandler('iblock', 'OnBeforeIBlockElementUpdate', ['Belveb\\Canteen\\MenuEvents', 'onBeforeUpdate']);
AddEventHandler('iblock', 'OnAfterIBlockElementUpdate', ['Belveb\\Canteen\\MenuEvents', 'onAfterUpdate']);

// Old iblock event: only a compatible handler receives the element id.
EventManager::getInstance()->addEventHandlerCompatible('iblock', 'OnBeforeIBlockElementDelete', ['Belveb\\Awards\\CategoryEvents', 'onBeforeDelete']);
AddEventHandler('iblock', 'OnBeforeIBlockElementAdd', ['Belveb\\Vacancies\\VacancyEvents', 'onBeforeSave']);
AddEventHandler('iblock', 'OnBeforeIBlockElementUpdate', ['Belveb\\Vacancies\\VacancyEvents', 'onBeforeSave']);
EventManager::getInstance()->addEventHandlerCompatible('iblock', 'OnBeforeIBlockElementDelete', ['Belveb\\Vacancies\\VacancyEvents', 'onBeforeDelete']);
EventManager::getInstance()->addEventHandler('', 'OnBelvebBookingCreated', ['Belveb\\Notify\\BookingNotifier', 'onCreated']);
EventManager::getInstance()->addEventHandler('', 'OnBelvebBirthdayCongratulated', ['Belveb\\Notify\\BirthdayNotifier', 'onCongratulated']);
EventManager::getInstance()->addEventHandler('', 'OnBelvebEmployeeWelcomed', ['Belveb\\Notify\\WelcomeNotifier', 'onWelcomed']);
