<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @var array $arParams */

$items = is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [];
?>
<section class="belveb-board" data-board>
    <?php if ($items === []) { ?>
        <p class="belveb-board__empty"><?= GetMessage('BELVEB_BOARD_EMPTY') ?></p>
    <?php } ?>
    <div class="belveb-board__grid">
        <?php foreach ($items as $index => $item) {
            $this->AddEditAction(
                $item['ID'],
                $item['EDIT_LINK'],
                CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_EDIT')
            );
            $this->AddDeleteAction(
                $item['ID'],
                $item['DELETE_LINK'],
                CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_DELETE'),
                ['CONFIRM' => GetMessage('BELVEB_BOARD_DELETE_CONFIRM')]
            );
            $name = (string) ($item['NAME'] ?? '');
            $post = (string) ($item['BOARD_POST'] ?? '');
            $photo = (string) ($item['BOARD_PHOTO'] ?? '');
            ?>
            <article class="belveb-board__item" id="<?= $this->GetEditAreaId($item['ID']) ?>">
                <button
                    type="button"
                    class="belveb-board__card"
                    data-board-open="<?= (int) $index ?>"
                    data-board-title="<?= htmlspecialcharsbx($name) ?>"
                >
                    <?php if ($photo !== '') { ?>
                        <span class="belveb-board__photo">
                            <img src="<?= htmlspecialcharsbx($photo) ?>" alt="">
                        </span>
                    <?php } ?>
                    <span class="belveb-board__name"><?= htmlspecialcharsbx($name) ?></span>
                    <?php if ($post !== '') { ?>
                        <span class="belveb-board__post"><?= htmlspecialcharsbx($post) ?></span>
                    <?php } ?>
                </button>
                <template data-board-person="<?= (int) $index ?>">
                    <div class="belveb-board__person">
                        <?php if ($photo !== '') { ?>
                            <span class="belveb-board__avatar">
                                <img src="<?= htmlspecialcharsbx($photo) ?>" alt="">
                            </span>
                        <?php } ?>
                        <span class="belveb-board__heading">
                            <span class="belveb-board__panel-name"><?= htmlspecialcharsbx($name) ?></span>
                            <?php if ($post !== '') { ?>
                                <span class="belveb-board__panel-post"><?= htmlspecialcharsbx($post) ?></span>
                            <?php } ?>
                        </span>
                    </div>
                    <?php if ((string) ($item['BOARD_BIO'] ?? '') !== '') { ?>
                        <div class="belveb-board__bio belveb-editor"><?= $item['BOARD_BIO'] ?></div>
                    <?php } ?>
                </template>
            </article>
        <?php } ?>
    </div>
    <div class="belveb-board__layer" data-board-layer>
        <button type="button" class="belveb-board__shade" data-board-shade aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_BOARD_CLOSE')) ?>"></button>
        <aside class="belveb-board__panel" role="dialog" aria-modal="true" aria-labelledby="belveb-board-title" data-board-panel>
            <button type="button" class="belveb-board__close" data-board-close aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_BOARD_CLOSE')) ?>">
                <svg width="30" height="30" viewBox="0 0 30 30" aria-hidden="true"><path d="M8 8l14 14M22 8 8 22" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
            <h2 class="belveb-board__sr" id="belveb-board-title" data-board-panel-title></h2>
            <div data-board-panel-body></div>
        </aside>
    </div>
</section>
