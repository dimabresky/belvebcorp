<?php

// Access: authenticated Bitrix users. POST is required.
// Deletes one file row owned by the current user. The binary is removed only for an upload.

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

$raw = $request->getPost('id');
if (is_array($raw) || is_object($raw) || !is_scalar($raw) || preg_match('/^[1-9][0-9]{0,9}$/', (string) $raw) !== 1) {
    http_response_code(400);
    echo Json::encode(['error' => 'invalid']);
    die();
}

$result = LibraryService::deleteFile(LibraryService::userId(), (int) $raw);
if ($result !== 'deleted') {
    $status = match ($result) {
        'missing' => 404,
        'unavailable' => 503,
        'forbidden' => 403,
        default => 500,
    };
    http_response_code($status);
    echo Json::encode(['error' => $result]);
    die();
}

echo Json::encode(['id' => (int) $raw]);
die();
