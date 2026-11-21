<?php

namespace Belveb\Media;

use Bitrix\Iblock\Component\Tools;
use Bitrix\Main\Application;

/**
 * 404 for media pages. The core includes /404.php itself and fails with 500 when the file is missing.
 */
final class NotFound
{
    /**
     * @param string $text shown only when the site has no /404.php
     */
    public static function show(string $text): void
    {
        $hasPage = is_file(Application::getDocumentRoot() . '/404.php');
        Tools::process404($hasPage ? '' : $text, true, true, $hasPage);
    }
}
