<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Absence\Access;
use Belveb\People\Search;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !check_bitrix_sessid() || !Access::canManage()) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo '{"error":"forbidden"}';
    die();
}

header('Content-Type: application/json; charset=UTF-8');
try {
    $items = [];
    foreach (Search::find((string) ($_GET['q'] ?? '')) as $item) {
        $items[] = [
            'id' => (int) ($item['id'] ?? 0),
            'name' => (string) ($item['name'] ?? ''),
        ];
    }
    echo \Bitrix\Main\Web\Json::encode(['items' => $items]);
} catch (\Throwable $exception) {
    \AddMessage2Log($exception->getMessage(), 'belveb.absence');
    echo '{"items":[]}';
}
die();
