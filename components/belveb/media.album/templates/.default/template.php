<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @var string $templateFolder */

use Belveb\Media\AlbumPage;
use Belveb\Media\ZipResponse;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');
$this->addExternalCss(SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.css');
$this->addExternalCss(SITE_TEMPLATE_PATH . '/js/photoswipe/photoswipe.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/photoswipe/photoswipe.js');

include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/pagination.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/loader.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/photoswipe.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/modal.php';

$header = $arResult['HEADER'];
$messages = [];
foreach ([
    'SELECTED_PLURAL_0', 'SELECTED_PLURAL_1', 'SELECTED_PLURAL_2', 'CLEAR', 'SELECT_PHOTO', 'LIMIT', 'EMPTY_TITLE', 'EMPTY_TEXT',
    'ERROR_TITLE', 'ERROR_TEXT', 'RETRY', 'LOADING', 'GRID_LABEL', 'PAGER_NAV',
    'PSWP_CLOSE', 'PSWP_ZOOM', 'PSWP_PREV', 'PSWP_NEXT', 'PSWP_ERROR', 'PSWP_DOWNLOAD',
    'DL_ALBUM', 'DL_SELECTED', 'DL_PREPARING', 'DL_STARTED_PLURAL_0', 'DL_STARTED_PLURAL_1', 'DL_STARTED_PLURAL_2', 'DL_FAILED', 'DL_ERROR',
    'MODAL_TITLE', 'MODAL_TEXT', 'MODAL_CLOSE', 'MODAL_CLOSE_X', 'MODAL_DOWNLOAD', 'MODAL_DOWNLOADING', 'UNIT_GB', 'UNIT_MB', 'UNIT_KB',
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
    'modalJs' => SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.js',
    'cookie' => ZipResponse::COOKIE,
    'iconGallery' => SITE_TEMPLATE_PATH . '/images/icon-gallery.svg',
    'iconCross' => SITE_TEMPLATE_PATH . '/images/icon-cross.svg',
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
            <?php include __DIR__ . '/ui/download.php'; ?>
            <?php include __DIR__ . '/ui/states.php'; ?>
            <div v-else>
                <?php include __DIR__ . '/ui/grid.php'; ?>
            </div>
            <ui-pagination v-if="pages > 1" look="news" :page="page" :pages="pages" :label="pagerLabels.nav" @change="goPage"></ui-pagination>
        </div>
    </template>
</section>
