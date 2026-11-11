<?php

// Access: authenticated Bitrix users. POST is required.
// One uploaded file: pdf, docx or xlsx, at most 50 MB, into the user's folder or the root.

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

$rawFolder = $request->getPost('folder');
$folderId = 0;
if ($rawFolder !== null && $rawFolder !== '' && $rawFolder !== '0') {
    if (is_array($rawFolder) || is_object($rawFolder) || preg_match('/^[1-9][0-9]{0,9}$/', (string) $rawFolder) !== 1) {
        http_response_code(400);
        echo Json::encode(['error' => 'invalid']);
        die();
    }
    $folderId = (int) $rawFolder;
}

$file = $request->getFile('file');
if (!is_array($file)) {
    http_response_code(400);
    echo Json::encode(['error' => 'empty']);
    die();
}

$result = LibraryService::upload(LibraryService::userId(), $folderId, $file);
if (isset($result['error'])) {
    $error = (string) $result['error'];
    $status = match ($error) {
        'missing' => 404,
        'unavailable' => 503,
        'failed' => 500,
        'forbidden' => 403,
        default => 400,
    };
    http_response_code($status);
    echo Json::encode(['error' => $error]);
    die();
}

echo Json::encode($result);
die();
