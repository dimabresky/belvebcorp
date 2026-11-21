<?php

namespace Belveb;

use Bitrix\Main\Web\Json;

/**
 * Stops every script in local/ajax/ until the Bitrix user is logged in.
 * A guest gets HTTP 403 and JSON. The kernel auth form is not rendered.
 */
final class AjaxAccessEvents
{
    public static function onProlog(): void
    {
        if (!self::isLocalAjaxScript()) {
            return;
        }

        self::denyUnlessAuthorized();
    }

    /**
     * Call at the top of an ajax script, before reading the request.
     */
    public static function denyUnlessAuthorized(): void
    {
        global $USER;

        if (is_object($USER) && $USER->IsAuthorized() === true) {
            return;
        }

        self::forbidden();
    }

    private static function isLocalAjaxScript(): bool
    {
        $root = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $file = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        if ($root === false || $file === false) {
            return false;
        }

        $ajaxDir = realpath($root . '/local/ajax');
        if ($ajaxDir === false) {
            return false;
        }

        $prefix = $ajaxDir . DIRECTORY_SEPARATOR;

        return $file === $ajaxDir || str_starts_with($file, $prefix);
    }

    private static function forbidden(): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (!headers_sent()) {
            header_remove('X-Bitrix-Ajax-Status');
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
        }

        echo Json::encode(['error' => 'forbidden']);
        die();
    }
}
