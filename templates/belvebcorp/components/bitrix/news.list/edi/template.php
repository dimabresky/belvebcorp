<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @var array $arParams */

$items = is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [];
$icon = $this->GetFolder() . '/images/file-line.svg';

if (!function_exists('belvebEdiCount')) {
    function belvebEdiCount(int $count): string
    {
        $mod100 = $count % 100;
        $mod10 = $count % 10;
        if ($mod100 >= 11 && $mod100 <= 14) {
            $phrase = 'BELVEB_EDI_DOCS_MANY';
        } elseif ($mod10 === 1) {
            $phrase = 'BELVEB_EDI_DOCS_ONE';
        } elseif ($mod10 >= 2 && $mod10 <= 4) {
            $phrase = 'BELVEB_EDI_DOCS_FEW';
        } else {
            $phrase = 'BELVEB_EDI_DOCS_MANY';
        }

        return (string) GetMessage($phrase, ['#COUNT#' => $count]);
    }
}
?>
<section
    class="belveb-edi"
    data-edi-board
    data-edi-empty="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_EDI_EMPTY')) ?>"
    data-edi-favorite-url="/local/ajax/edi_favorite.php"
    data-edi-mark="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_EDI_MARK')) ?>"
    data-edi-unmark="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_EDI_UNMARK')) ?>"
>
    <?php if ($items === []) { ?>
        <p class="belveb-edi__empty"><?= GetMessage('BELVEB_EDI_LIST_EMPTY') ?></p>
    <?php } ?>
    <div class="belveb-edi__grid">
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
                ['CONFIRM' => GetMessage('BELVEB_EDI_DELETE_CONFIRM')]
            );
            $name = (string) ($item['NAME'] ?? '');
            $files = is_array($item['EDI_FILES'] ?? null) ? $item['EDI_FILES'] : [];
            ?>
            <article class="belveb-edi__card" id="<?= $this->GetEditAreaId($item['ID']) ?>">
                <h2 class="belveb-edi__title"><?= htmlspecialcharsbx($name) ?></h2>
                <div class="belveb-edi__foot">
                    <button
                        type="button"
                        class="belveb-edi__open"
                        data-edi-open="<?= (int) $index ?>"
                        data-edi-title="<?= htmlspecialcharsbx($name) ?>"
                    ><?= GetMessage('BELVEB_EDI_OPEN') ?></button>
                    <p class="belveb-edi__count"><?= htmlspecialcharsbx(belvebEdiCount(count($files))) ?></p>
                </div>
                <template data-edi-files="<?= (int) $index ?>">
                    <?php if ($files === []) { ?>
                        <p class="belveb-edi__empty"><?= GetMessage('BELVEB_EDI_EMPTY') ?></p>
                    <?php } else { ?>
                        <div class="belveb-edi__files">
                            <?php foreach ($files as $fileIndex => $file) {
                                $starMask = 'edi-star-' . (int) $index . '-' . (int) $fileIndex;
                                ?>
                                <article class="belveb-edi__file">
                                    <span class="belveb-edi__icon">
                                        <img src="<?= htmlspecialcharsbx($icon) ?>" width="44.5714" height="60" alt="">
                                        <?php if ($file['LABEL'] !== '') { ?>
                                            <span class="belveb-edi__label" style="background-color: <?= htmlspecialcharsbx($file['COLOR']) ?>"><?= htmlspecialcharsbx($file['LABEL']) ?></span>
                                        <?php } ?>
                                    </span>
                                    <span class="belveb-edi__file-body">
                                        <a class="belveb-edi__file-name" href="<?= htmlspecialcharsbx($file['SRC']) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialcharsbx($file['NAME']) ?></a>
                                        <span class="belveb-edi__tools">
                                            <a class="belveb-edi__tool" href="<?= htmlspecialcharsbx($file['SRC']) ?>" download aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_EDI_DOWNLOAD')) ?>">
                                                <span class="doc-file-tool-icon" style="-webkit-mask-image: url(&quot;/local/components/belveb/doc.favorites/templates/.default/images/download.png&quot;); mask-image: url(&quot;/local/components/belveb/doc.favorites/templates/.default/images/download.png&quot;);"></span>
                                            </a>
                                            <button
                                                type="button"
                                                class="belveb-edi__tool"
                                                data-edi-star
                                                data-file-id="<?= (int) ($file['ID'] ?? 0) ?>"
                                                data-element-id="<?= (int) ($item['ID'] ?? 0) ?>"
                                                aria-pressed="false"
                                                aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_EDI_MARK')) ?>"
                                            >
                                                <img class="belveb-edi__star-active" src="/local/templates/belvebcorp/images/resources/icon-star-active.svg" width="25" height="24" alt="">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="25" height="24" viewBox="0 0 25 24" fill="none" aria-hidden="true">
                                                    <mask id="<?= htmlspecialcharsbx($starMask) ?>" fill="white">
                                                        <path d="M10.985 0.940313C11.6038 -0.313438 13.3925 -0.313438 14.0113 0.940313L16.9588 6.91281L23.55 7.87031C24.9338 8.07031 25.4863 9.77281 24.485 10.7491L19.715 15.3978L20.8413 21.9603C21.0788 23.3403 19.6313 24.3916 18.3925 23.7403L12.4975 20.6403L6.60379 23.7403C5.36629 24.3903 3.91879 23.3403 4.15379 21.9616L5.28004 15.3978L0.511289 10.7478C-0.489961 9.77281 0.0625393 8.07156 1.44629 7.87031L8.03754 6.91281L10.985 0.940313Z"/>
                                                    </mask>
                                                    <path class="belveb-edi__star" d="M10.985 0.940313C11.6038 -0.313438 13.3925 -0.313438 14.0113 0.940313L16.9588 6.91281L23.55 7.87031C24.9338 8.07031 25.4863 9.77281 24.485 10.7491L19.715 15.3978L20.8413 21.9603C21.0788 23.3403 19.6313 24.3916 18.3925 23.7403L12.4975 20.6403L6.60379 23.7403C5.36629 24.3903 3.91879 23.3403 4.15379 21.9616L5.28004 15.3978L0.511289 10.7478C-0.489961 9.77281 0.0625393 8.07156 1.44629 7.87031L8.03754 6.91281L10.985 0.940313Z" stroke-width="4" stroke="currentColor" mask="url(#<?= htmlspecialcharsbx($starMask) ?>)"/>
                                                </svg>
                                            </button>
                                        </span>
                                    </span>
                                </article>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </template>
            </article>
        <?php } ?>
    </div>
    <div class="belveb-edi__layer" data-edi-layer>
        <button type="button" class="belveb-edi__shade" data-edi-shade aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_EDI_CLOSE')) ?>"></button>
        <aside class="belveb-edi__panel" role="dialog" aria-modal="true" aria-labelledby="belveb-edi-title" data-edi-panel>
            <button type="button" class="belveb-edi__close" data-edi-close aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_EDI_CLOSE')) ?>">
                <svg width="30" height="30" viewBox="0 0 30 30" aria-hidden="true"><path d="M8 8l14 14M22 8 8 22" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
            <h2 class="belveb-edi__panel-title" id="belveb-edi-title" data-edi-panel-title></h2>
            <p class="belveb-edi__lead"><?= GetMessage('BELVEB_EDI_MATERIALS') ?></p>
            <div data-edi-panel-body></div>
        </aside>
    </div>
</section>
