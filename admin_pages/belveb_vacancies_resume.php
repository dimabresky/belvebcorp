<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Vacancies\Access;
use Belveb\Vacancies\AdminQuery;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);
Access::requirePage();

$id = (int) ($_REQUEST['id'] ?? $_REQUEST['ID'] ?? 0);
$row = $id > 0 ? AdminQuery::get($id) : null;
$fileId = is_array($row) ? (int) ($row['RESUME_FILE_ID'] ?? 0) : 0;
$file = $fileId > 0 ? \CFile::GetFileArray($fileId) : false;

if (!is_array($row) || !is_array($file)) {
    \CHTTP::SetStatus('404 Not Found');
    $APPLICATION->SetTitle(Loc::getMessage('BELVEB_VACANCIES_ADM_RESUME_MISSING'));
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';
    CAdminMessage::ShowMessage([
        'TYPE' => 'ERROR',
        'MESSAGE' => Loc::getMessage('BELVEB_VACANCIES_ADM_RESUME_MISSING'),
    ]);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}

$name = trim((string) ($file['ORIGINAL_NAME'] ?? ''));
if ($name === '') {
    $name = trim((string) ($file['FILE_NAME'] ?? 'resume'));
}
header('Cache-Control: private, no-store');
\CFile::ViewByUser($file, [
    'force_download' => true,
    'attachment_name' => $name,
    'cache_time' => 0,
]);
