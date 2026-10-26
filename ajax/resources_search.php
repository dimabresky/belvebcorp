<?php

// Access: authenticated Bitrix users. POST and sessid are required.
// BREAKING: a guest is rejected before the query is read. Response is HTTP 403 JSON, not the auth form.

define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);
define('PUBLIC_AJAX_MODE', true);
define('BX_SECURITY_SHOW_MESSAGE', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\AjaxAccessEvents;
use Belveb\ResourcesSearch;
use Bitrix\Main\Context;
use Bitrix\Main\Web\Json;

require dirname(__DIR__) . '/php_interface/include/classes/ResourcesSearch.php';

AjaxAccessEvents::denyUnlessAuthorized();

header('Content-Type: application/json; charset=UTF-8');

$request = Context::getCurrent()->getRequest();

if (!$request->isPost() || check_bitrix_sessid() !== true) {
    http_response_code(403);
    echo Json::encode(['error' => 'forbidden']);
    die();
}

$raw = $request->getPost('q');
$query = is_string($raw) ? ResourcesSearch::normalize($raw) : '';
$ids = $query === '' ? [] : ResourcesSearch::findIds($query);

echo Json::encode(['ids' => $ids]);
die();
