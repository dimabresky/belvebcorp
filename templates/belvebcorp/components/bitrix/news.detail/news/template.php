<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
/** @var CBitrixComponentTemplate $this */

$this->addExternalCss(SITE_TEMPLATE_PATH . '/js/photoswipe/photoswipe.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/photoswipe/photoswipe.js');

$gallery = is_array($arResult['NEWS_GALLERY'] ?? null) ? $arResult['NEWS_GALLERY'] : [];
$galleryCols = (int) ($arResult['NEWS_GALLERY_COLS'] ?? 3);
$galleryAbove = ($arResult['NEWS_GALLERY_PLACE'] ?? 'below') === 'above';
$renderGallery = static function () use ($gallery, $galleryCols): void {
    if ($gallery === []) {
        return;
    } ?>
    <div class="belveb-news-gallery" style="--news-gallery-cols: <?= $galleryCols ?>" data-news-gallery>
        <div class="belveb-news-gallery__view">
            <div class="belveb-news-gallery__track" data-news-gallery-track>
                <?php foreach ($gallery as $photo) { ?>
                    <a href="<?= htmlspecialcharsbx((string) $photo['src']) ?>" data-pswp-width="<?= (int) $photo['width'] ?>" data-pswp-height="<?= (int) $photo['height'] ?>">
                        <img src="<?= htmlspecialcharsbx((string) $photo['src']) ?>" alt="<?= htmlspecialcharsbx((string) ($photo['alt'] ?? '')) ?>">
                    </a>
                <?php } ?>
            </div>
        </div>
        <?php if (count($gallery) > $galleryCols) { ?>
            <button type="button" class="belveb-news-gallery__prev" data-news-gallery-prev aria-label="<?= htmlspecialcharsbx(GetMessage('BELVEB_NEWS_GALLERY_PREV')) ?>" hidden></button>
            <button type="button" class="belveb-news-gallery__next" data-news-gallery-next aria-label="<?= htmlspecialcharsbx(GetMessage('BELVEB_NEWS_GALLERY_NEXT')) ?>"></button>
        <?php } ?>
    </div>
<?php };

$date = (string) ($arResult['DISPLAY_ACTIVE_FROM'] ?? '');
$thread = is_array($arResult['NEWS_THREAD'] ?? null) ? $arResult['NEWS_THREAD'] : [];
$canReact = !empty($arResult['NEWS_CAN_REACT']);
$elementId = (int) ($arResult['ID'] ?? 0);

$replyWord = static function (int $count): string {
    $n = abs($count) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) {
        return (string) GetMessage('BELVEB_NEWS_REPLY_MANY');
    }
    if ($n1 > 1 && $n1 < 5) {
        return (string) GetMessage('BELVEB_NEWS_REPLY_FEW');
    }
    if ($n1 === 1) {
        return (string) GetMessage('BELVEB_NEWS_REPLY_ONE');
    }

    return (string) GetMessage('BELVEB_NEWS_REPLY_MANY');
};

$avatar = static function (array $item): void {
    if (($item['photo'] ?? '') !== '') { ?>
        <img src="<?= htmlspecialcharsbx((string) $item['photo']) ?>" alt="" width="50" height="50">
    <?php } else { ?>
        <span><?= htmlspecialcharsbx(mb_substr((string) ($item['name'] ?? ''), 0, 1)) ?></span>
    <?php }
};
?>
<article class="belveb-news-detail">
    <div class="belveb-news-detail__meta">
        <?php if (($arResult['NEWS_SECTION'] ?? '') !== '') { ?>
            <span class="belveb-news-detail__badge"><?= htmlspecialcharsbx($arResult['NEWS_SECTION']) ?></span>
        <?php } ?>
        <?php if ($date !== '') { ?>
            <time class="belveb-news-detail__date">
                <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><rect x="2.2" y="3.2" width="13.6" height="12.2" rx="2" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M2.2 7.2h13.6M6 2.2v2.4M12 2.2v2.4" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
                <?= htmlspecialcharsbx($date) ?> <?= GetMessage('BELVEB_NEWS_YEAR_SUFFIX') ?>
            </time>
        <?php } ?>
        <span class="belveb-news-detail__stats">
            <?php if ($canReact) { ?>
                <button type="button" class="belveb-news-detail__stat<?= !empty($arResult['NEWS_LIKED']) ? ' is-liked' : '' ?>" data-news-like data-like-off="<?= belvebTemplateImage('news/icon-like.svg') ?>" data-like-on="<?= belvebTemplateImage('news/icon-like-active.svg') ?>" aria-pressed="<?= !empty($arResult['NEWS_LIKED']) ? 'true' : 'false' ?>" aria-label="<?= GetMessage('BELVEB_NEWS_LIKE') ?>">
                    <img src="<?= belvebTemplateImage(!empty($arResult['NEWS_LIKED']) ? 'news/icon-like-active.svg' : 'news/icon-like.svg') ?>" width="20" height="20" alt="">
                    <span data-news-like-count><?= (int) ($arResult['NEWS_LIKES'] ?? 0) ?></span>
                </button>
            <?php } else { ?>
                <span class="belveb-news-detail__stat<?= !empty($arResult['NEWS_LIKED']) ? ' is-liked' : '' ?>">
                    <img src="<?= belvebTemplateImage(!empty($arResult['NEWS_LIKED']) ? 'news/icon-like-active.svg' : 'news/icon-like.svg') ?>" width="20" height="20" alt="">
                    <span><?= (int) ($arResult['NEWS_LIKES'] ?? 0) ?></span>
                </span>
            <?php } ?>
            <a class="belveb-news-detail__stat" href="#news-comments" data-news-comments-link>
                <img src="<?= belvebTemplateImage('news/icon-comment.svg') ?>" width="20" height="20" alt="">
                <span data-news-comment-count><?= (int) ($arResult['NEWS_COMMENTS'] ?? 0) ?></span>
            </a>
            <span class="belveb-news-detail__stat">
                <img src="<?= belvebTemplateImage('news/icon-eye.svg') ?>" width="20" height="20" alt="">
                <span><?= (int) ($arResult['NEWS_VIEWS'] ?? 0) ?></span>
            </span>
        </span>
    </div>
    <?php if (($arResult['NEWS_AUTHOR'] ?? '') !== '') { ?>
        <p class="belveb-news-detail__author">
            <?php if (($arResult['NEWS_PHOTO'] ?? '') !== '') { ?>
                <img src="<?= htmlspecialcharsbx($arResult['NEWS_PHOTO']) ?>" alt="" width="25" height="25">
            <?php } else { ?>
                <span><?= htmlspecialcharsbx(mb_substr((string) $arResult['NEWS_AUTHOR'], 0, 1)) ?></span>
            <?php } ?>
            <?= htmlspecialcharsbx($arResult['NEWS_AUTHOR']) ?>
        </p>
    <?php } ?>
    <h2><?= htmlspecialcharsbx((string) ($arResult['NEWS_NAME'] ?? '')) ?></h2>
    <?php if (($arResult['NEWS_PICTURE'] ?? '') !== '') { ?>
        <img class="belveb-news-detail__photo" src="<?= htmlspecialcharsbx($arResult['NEWS_PICTURE']) ?>" alt="">
    <?php } ?>
    <?php if ($galleryAbove) {
        $renderGallery();
    } ?>
    <div class="belveb-news-detail__text belveb-editor"><?= $arResult['NEWS_HTML'] ?></div>
    <?php if (!$galleryAbove) {
        $renderGallery();
    } ?>
</article>

<?php if ($canReact) { ?>
<section class="belveb-news-form" data-news-form data-news-id="<?= $elementId ?>" data-sessid="<?= bitrix_sessid() ?>" data-reply-label="<?= htmlspecialcharsbx(GetMessage('BELVEB_NEWS_REPLY')) ?>">
    <h2 data-news-form-title data-title="<?= htmlspecialcharsbx(GetMessage('BELVEB_NEWS_COMMENT_TITLE')) ?>"><?= $thread === [] ? GetMessage('BELVEB_NEWS_COMMENT_FIRST') : GetMessage('BELVEB_NEWS_COMMENT_TITLE') ?></h2>
    <div class="belveb-news-form__box" data-news-form-box>
        <div class="belveb-news-form__line">
            <span class="belveb-news-form__pencil" aria-hidden="true">
                <img src="<?= belvebTemplateImage('news/icon-pencil.svg') ?>" width="16" height="16" alt="">
            </span>
            <span class="belveb-news-form__mention" data-news-mention hidden></span>
            <textarea class="belveb-news-form__text" data-news-text maxlength="10000" placeholder="<?= htmlspecialcharsbx(GetMessage('BELVEB_NEWS_COMMENT_PLACEHOLDER')) ?>"></textarea>
        </div>
        <div class="belveb-news-form__bar">
            <span data-news-counter>0/10000</span>
            <button type="button" class="belveb-news-form__cancel" data-news-cancel hidden><?= GetMessage('BELVEB_NEWS_COMMENT_CANCEL') ?></button>
            <button type="button" class="belveb-news-form__send" data-news-send><?= GetMessage('BELVEB_NEWS_COMMENT_SEND') ?></button>
        </div>
    </div>
</section>
<?php } ?>

<section class="belveb-news-comments" id="news-comments" data-news-comments<?= $thread === [] ? ' hidden' : '' ?>>
    <h2><?= GetMessage('BELVEB_NEWS_COMMENTS') ?></h2>
    <div class="belveb-news-comments__list" data-news-thread>
        <?php foreach ($thread as $item) {
            $replies = is_array($item['replies'] ?? null) ? $item['replies'] : [];
            ?>
            <article class="belveb-news-comments__item" data-comment-id="<?= (int) $item['id'] ?>">
                <div class="belveb-news-comments__person">
                    <span class="belveb-news-comments__avatar"><?php $avatar($item); ?></span>
                    <div>
                        <p class="belveb-news-comments__head">
                            <strong><?= htmlspecialcharsbx((string) $item['name']) ?></strong>
                            <time><?= htmlspecialcharsbx((string) $item['date']) ?></time>
                        </p>
                        <p class="belveb-news-comments__text"><?= htmlspecialcharsbx((string) $item['text']) ?></p>
                        <p class="belveb-news-comments__actions">
                            <?php if ($canReact) { ?>
                                <button type="button" data-news-reply data-parent="<?= (int) $item['id'] ?>" data-name="<?= htmlspecialcharsbx((string) $item['name']) ?>"><?= GetMessage('BELVEB_NEWS_REPLY') ?></button>
                            <?php } ?>
                            <?php if ($replies !== []) { ?>
                                <span><?= count($replies) ?> <?= htmlspecialcharsbx($replyWord(count($replies))) ?></span>
                            <?php } ?>
                        </p>
                    </div>
                </div>
                <?php foreach ($replies as $reply) { ?>
                    <article class="belveb-news-comments__item belveb-news-comments__item--reply" data-comment-id="<?= (int) $reply['id'] ?>">
                        <div class="belveb-news-comments__person">
                            <span class="belveb-news-comments__avatar"><?php $avatar($reply); ?></span>
                            <div>
                                <p class="belveb-news-comments__head">
                                    <strong><?= htmlspecialcharsbx((string) $reply['name']) ?></strong>
                                    <time><?= htmlspecialcharsbx((string) $reply['date']) ?></time>
                                </p>
                                <p class="belveb-news-comments__text"><?= htmlspecialcharsbx((string) $reply['text']) ?></p>
                                <?php if ($canReact) { ?>
                                    <p class="belveb-news-comments__actions">
                                        <button type="button" data-news-reply data-parent="<?= (int) $reply['id'] ?>" data-name="<?= htmlspecialcharsbx((string) $reply['name']) ?>"><?= GetMessage('BELVEB_NEWS_REPLY') ?></button>
                                    </p>
                                <?php } ?>
                            </div>
                        </div>
                    </article>
                <?php } ?>
            </article>
        <?php } ?>
    </div>
</section>
