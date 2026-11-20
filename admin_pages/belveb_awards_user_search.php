<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Awards\Access;
use Belveb\Awards\EmployeeSearch;
use Bitrix\Main\Web\Json;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !check_bitrix_sessid() || !Access::canManage()) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo '{"error":"forbidden"}';
    die();
}

header('Content-Type: application/json; charset=UTF-8');
try {
    echo Json::encode(['items' => EmployeeSearch::find((string) ($_GET['q'] ?? ''))]);
} catch (\Throwable $exception) {
    \AddMessage2Log($exception->getMessage(), 'belveb.awards');
    echo '{"items":[]}';
}
die();
