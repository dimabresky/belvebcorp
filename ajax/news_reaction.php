<?php

define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);
define('PUBLIC_AJAX_MODE', true);
define('BX_SECURITY_SHOW_MESSAGE', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\AjaxAccessEvents;
use Belveb\News\Reactions;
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

$action = (string) $request->getPost('action');
$rawId = $request->getPost('id');
if (!in_array($action, ['like', 'comment'], true) || is_array($rawId) || is_object($rawId) || !is_scalar($rawId) || preg_match('/^[1-9][0-9]{0,9}$/', (string) $rawId) !== 1) {
    http_response_code(400);
    echo Json::encode(['error' => 'invalid']);
    die();
}

global $USER;
$userId = is_object($USER) ? (int) $USER->GetID() : 0;
$elementId = (int) $rawId;

if ($action === 'like') {
    $result = Reactions::toggle($elementId, $userId);
    if ($result === null) {
        http_response_code(404);
        echo Json::encode(['error' => 'not_found']);
        die();
    }
    echo Json::encode($result);
    die();
}

$parentRaw = $request->getPost('parent');
$parentId = 0;
if ($parentRaw !== null && $parentRaw !== '') {
    if (is_array($parentRaw) || is_object($parentRaw) || !is_scalar($parentRaw) || preg_match('/^[1-9][0-9]{0,9}$/', (string) $parentRaw) !== 1) {
        http_response_code(400);
        echo Json::encode(['error' => 'invalid']);
        die();
    }
    $parentId = (int) $parentRaw;
}
$text = $request->getPost('text');
if (!is_string($text)) {
    http_response_code(400);
    echo Json::encode(['error' => 'invalid']);
    die();
}
$comment = Reactions::add($elementId, $userId, $parentId, $text);
if ($comment === null) {
    http_response_code(400);
    echo Json::encode(['error' => 'invalid']);
    die();
}
echo Json::encode($comment);
die();
