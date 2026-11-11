<?php

// Access: authenticated Bitrix users. GET is required.
// Streams one file owned by the current user. The public /upload path is not returned.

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

$request = Context::getCurrent()->getRequest();
if (!$request->isGet()) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo Json::encode(['error' => 'forbidden']);
    die();
}

$raw = $request->get('id');
if (is_array($raw) || is_object($raw) || !is_scalar($raw) || preg_match('/^[1-9][0-9]{0,9}$/', (string) $raw) !== 1) {
    http_response_code(400);
    header('Content-Type: application/json; charset=UTF-8');
    echo Json::encode(['error' => 'invalid']);
    die();
}

$file = LibraryService::download(LibraryService::userId(), (int) $raw);
if ($file === null) {
    http_response_code(404);
    header('Content-Type: application/json; charset=UTF-8');
    echo Json::encode(['error' => 'not_found']);
    die();
}

$name = str_replace(["\r", "\n", '"'], '', $file['name']);
$ascii = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? '';
if ($ascii === '' || $ascii === '_') {
    $ascii = 'file';
}

$size = filesize($file['path']);
header('Content-Type: ' . $file['type']);
header('Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
if ($size !== false) {
    header('Content-Length: ' . $size);
}

readfile($file['path']);
die();
