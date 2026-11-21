<?php

use Bitrix\Main\Page\Asset;
use Bitrix\Main\Web\Json;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_AVATAR_UI')) {
    return;
}

define('BELVEB_AVATAR_UI', true);

Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/js/ui/avatar.js');
?>
<script>
BX.message(<?= Json::encode([
    'BELVEB_AVATAR_ICON' => SITE_TEMPLATE_PATH . '/images/icon-user.svg',
]) ?>);
</script>
