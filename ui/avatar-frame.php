<?php

use Bitrix\Main\Page\Asset;
use Bitrix\Main\Web\Json;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_AVATAR_FRAME_UI')) {
    return;
}

define('BELVEB_AVATAR_FRAME_UI', true);

include __DIR__ . '/avatar.php';

Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/js/ui/avatar-frame.js');
?>
<script>
BX.message(<?= Json::encode([
    'BELVEB_AVATAR_FRAME_GIFT' => SITE_TEMPLATE_PATH . '/images/birthday/decor-gift.webp',
    'BELVEB_AVATAR_FRAME_CAKE' => SITE_TEMPLATE_PATH . '/images/birthday/decor-cake.webp',
]) ?>);
</script>
