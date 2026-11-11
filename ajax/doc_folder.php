<?php

// Access: authenticated Bitrix users. POST is required.
// Creates one personal folder named from the language file. Nesting is not stored.

define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);
define('PUBLIC_AJAX_MODE', true);
define('BX_SECURITY_SHOW_MESSAGE', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\AjaxAccessEvents;
use Belveb\Doc\LibraryService;
use Bitrix\Main\Context;
use Bitrix\Main\Web\Json;

AjaxAccessEvents::denyUnlessAuthorized();

header('Content-Type: application/json; charset=UTF-8');

$request = Context::getCurrent()->getRequest();
if (!$request->isPost()) {
    http_response_code(403);
    echo Json::encode(['error' => 'forbidden']);
    die();
}

$result = LibraryService::createFolder(LibraryService::userId());
if (isset($result['error'])) {
    $error = (string) $result['error'];
    $status = match ($error) {
        'unavailable' => 503,
        'forbidden' => 403,
        default => 500,
    };
    http_response_code($status);
    echo Json::encode(['error' => $error]);
    die();
}

echo Json::encode($result);
die();
