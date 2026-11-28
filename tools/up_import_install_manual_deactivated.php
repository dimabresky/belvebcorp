<?php

/**
 * Install UF_UP_MANUAL_DEACTIVATED user field for UP import.
 * 
 * This field marks users who were manually deactivated by an admin.
 * When set to 1 (true), the UP import will NOT reactivate the user.
 * 
 * Usage:
 *   php tools/up_import_install_manual_deactivated.php --local [--dry-run]
 * 
 * To manually mark a user as "do not reactivate":
 *   Open the user profile in admin panel and check the UF_UP_MANUAL_DEACTIVATED checkbox
 *   Or via CUser::Update with UF_UP_MANUAL_DEACTIVATED = 1
 */

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit(1);
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
if ($script === '' || realpath($script) !== realpath(__FILE__)) {
    fwrite(STDERR, "Run this file directly.\n");
    exit(1);
}

if (!in_array('--local', $argv ?? [], true)) {
    fwrite(STDERR, "Refusing to run without --local\n");
    exit(1);
}

$dryRun = in_array('--dry-run', $argv ?? [], true);

if (!isset($_SERVER['DOCUMENT_ROOT'])) {
    $_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__ . '/../..');
}
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

$fieldName = 'UF_UP_MANUAL_DEACTIVATED';

// Check if field already exists
$existing = \CUserTypeEntity::GetList([], [
    'ENTITY_ID' => 'USER',
    'FIELD_NAME' => $fieldName,
])->Fetch();

if (is_array($existing)) {
    echo "Field {$fieldName} already exists (ID: {$existing['ID']})\n";
    exit(0);
}

echo "Installing user field: {$fieldName}\n";
echo "Purpose: Mark users manually deactivated by admin (do not reactivate via UP import)\n";
echo "Type: Boolean (checkbox)\n";

if ($dryRun) {
    echo "(dry-run, skipping installation)\n";
    exit(0);
}

$entity = new \CUserTypeEntity();
$id = $entity->Add([
    'ENTITY_ID' => 'USER',
    'FIELD_NAME' => $fieldName,
    'USER_TYPE_ID' => 'boolean',
    'MULTIPLE' => 'N',
    'MANDATORY' => 'N',
    'SHOW_FILTER' => 'Y',
    'SHOW_IN_LIST' => 'Y',
    'EDIT_IN_LIST' => 'Y',
    'IS_SEARCHABLE' => 'N',
    'SETTINGS' => [
        'DEFAULT_VALUE' => 0,
        'DISPLAY' => 'CHECKBOX',
    ],
    'EDIT_FORM_LABEL' => [
        'ru' => 'Деактивирован вручную (не реактивировать через UP)',
        'en' => 'Manually deactivated (do not reactivate via UP)',
    ],
    'LIST_COLUMN_LABEL' => [
        'ru' => 'Деактивирован вручную',
        'en' => 'Manually deactivated',
    ],
    'LIST_FILTER_LABEL' => [
        'ru' => 'Деактивирован вручную',
        'en' => 'Manually deactivated',
    ],
]);

if ($id === false) {
    global $APPLICATION;
    $error = $APPLICATION->GetException();
    $message = $error ? $error->GetString() : 'Unknown error';
    fwrite(STDERR, "Failed to create field: {$message}\n");
    exit(1);
}

echo "✓ Field installed (ID: {$id})\n";
echo "\nTo mark a user as manually deactivated:\n";
echo "  1. Open user profile in admin panel\n";
echo "  2. Check the '{$fieldName}' checkbox\n";
echo "  3. Save\n";
echo "\nUsers with this flag will NOT be reactivated by UP import.\n";

exit(0);
