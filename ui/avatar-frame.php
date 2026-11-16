<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_AVATAR_FRAME_UI')) {
    return;
}

define('BELVEB_AVATAR_FRAME_UI', true);

include __DIR__ . '/avatar.php';
?>
<script>
BX.message(<?= \Bitrix\Main\Web\Json::encode([
    'BELVEB_AVATAR_FRAME_GIFT' => SITE_TEMPLATE_PATH . '/images/birthday/decor-gift.webp',
    'BELVEB_AVATAR_FRAME_CAKE' => SITE_TEMPLATE_PATH . '/images/birthday/decor-cake.webp',
]) ?>);
</script>
<script src="<?= htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/js/ui/avatar-frame.js') ?>"></script>
