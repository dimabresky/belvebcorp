<?php

// Access: authenticated Bitrix users. POST is required.
// BREAKING: a guest is rejected before the id is read. Response is HTTP 403 JSON, not the auth form.
// The id must be an active element of the resources iblock. Only the current user's favorite field is changed.

define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);
define('PUBLIC_AJAX_MODE', true);
define('BX_SECURITY_SHOW_MESSAGE', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\AjaxAccessEvents;
use Belveb\ResourcesFavorites;
use Bitrix\Main\Context;
use Bitrix\Main\Web\Json;

AjaxAccessEvents::denyUnlessAuthorized();

header('Content-Type: application/json; charset=UTF-8');

$request = Context::getCurrent()->getRequest();
if (!$request->isPost() || !check_bitrix_sessid()) {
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

$elementId = (int) $raw;
$result = ResourcesFavorites::toggleCurrent($elementId);

if ($result === 'added' || $result === 'removed') {
    echo Json::encode([
        'id' => $elementId,
        'favorite' => $result === 'added',
    ]);
    die();
}

if ($result === 'missing') {
    http_response_code(404);
    echo Json::encode(['error' => 'not_found']);
    die();
}

if ($result === 'invalid') {
    http_response_code(400);
    echo Json::encode(['error' => 'invalid']);
    die();
}

if ($result === 'limit') {
    http_response_code(409);
    echo Json::encode(['error' => 'limit']);
    die();
}

if ($result === 'failed') {
    http_response_code(500);
    echo Json::encode(['error' => 'failed']);
    die();
}

http_response_code(503);
echo Json::encode(['error' => 'unavailable']);
die();
