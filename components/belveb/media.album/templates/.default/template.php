<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @var string $templateFolder */

use Belveb\Media\AlbumPage;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');

include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/pager.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/photoswipe.php';

$header = $arResult['HEADER'];
$messages = [];
foreach ([
    'SELECTED_PLURAL_0', 'SELECTED_PLURAL_1', 'SELECTED_PLURAL_2', 'CLEAR', 'SELECT_PHOTO', 'LIMIT', 'EMPTY_TITLE', 'EMPTY_TEXT',
    'ERROR_TITLE', 'ERROR_TEXT', 'RETRY', 'GRID_LABEL', 'PAGER_NAV', 'PAGER_PREV', 'PAGER_NEXT',
    'PSWP_CLOSE', 'PSWP_ZOOM', 'PSWP_PREV', 'PSWP_NEXT', 'PSWP_ERROR', 'PSWP_DOWNLOAD',
] as $code) {
    $messages['BELVEB_MEDIA_ALBUM_' . $code] = (string) GetMessage('BELVEB_MEDIA_ALBUM_' . $code);
}
$payload = [
    'component' => (string) $arResult['COMPONENT'],
    'signed' => (string) $arResult['SIGNED'],
    'elementId' => (int) $header['id'],
    'backUrl' => (string) $header['backUrl'],
    'maxSelect' => (int) $arResult['MAX_SELECT'],
    'pageSize' => AlbumPage::PAGE_SIZE,
    'view' => $arResult['VIEW'],
];
?>
<section class="mt-6" aria-label="<?= htmlspecialcharsbx($header['name']) ?>">
    <?php include __DIR__ . '/ui/header.php'; ?>
    <script>
    BX.message(<?= Json::encode($messages) ?>);
    </script>
    <div id="media-album-root"></div>
    <script type="application/json" id="media-album-data"><?= Json::encode($payload) ?></script>
    <template id="media-album">
        <div>
            <?php include __DIR__ . '/ui/states.php'; ?>
            <div v-else>
                <?php include __DIR__ . '/ui/grid.php'; ?>
            </div>
            <ui-pager v-if="total > 0" :page="page" :pages="pages" :labels="pagerLabels" @change="goPage"></ui-pager>
        </div>
    </template>
</section>
