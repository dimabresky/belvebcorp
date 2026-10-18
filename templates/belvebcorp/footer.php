<?php

use Bitrix\Main\Localization\Loc;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

Loc::loadMessages(__FILE__);

$m = static function (string $code): string {
    return (string) Loc::getMessage($code);
};
?>
    </main>
</div>
<footer class="site-footer">
    <div class="site-footer-main">
        <div>
            <span class="logo-frame h-[85px] w-[125px]">
                <img src="<?= belvebTemplateImage('logo-footer.png') ?>" alt="<?= htmlspecialcharsbx($m('BELVEB_FOOTER_LOGO_ALT')) ?>">
            </span>
            <p class="mt-[31px] text-[15px] leading-[12px] tracking-[-0.18px]"><?= htmlspecialcharsbx($m('BELVEB_FOOTER_COMPANY')) ?></p>
            <p class="mt-[17px] text-[15px] leading-[12px] tracking-[-0.18px]"><?= htmlspecialcharsbx($m('BELVEB_FOOTER_ADDRESS')) ?></p>
        </div>
        <div class="pt-[41px]">
            <p class="font-support text-[20px] leading-normal font-semibold"><?= htmlspecialcharsbx($m('BELVEB_FOOTER_SUPPORT')) ?></p>
            <p class="mt-[9px] flex items-center gap-[9px]">
                <img src="<?= belvebTemplateImage('icon-phone.svg') ?>" width="16" height="16" alt="">
                <a class="font-support text-[13px] leading-[30px] whitespace-nowrap" href="tel:+375172156115"><?= htmlspecialcharsbx($m('BELVEB_FOOTER_PHONE')) ?></a>
            </p>
            <p class="flex items-center gap-[10px]">
                <img src="<?= belvebTemplateImage('icon-phone.svg') ?>" width="16" height="16" alt="">
                <span class="font-support text-[13px] leading-[30px] whitespace-nowrap"><?= htmlspecialcharsbx($m('BELVEB_FOOTER_SHORT_PHONE')) ?></span>
            </p>
        </div>
    </div>
    <div class="site-footer-bar">
        <span><?= htmlspecialcharsbx($m('BELVEB_FOOTER_COPYRIGHT')) ?></span>
        <a href="#"><?= htmlspecialcharsbx($m('BELVEB_FOOTER_SITEMAP')) ?></a>
        <a href="#"><?= htmlspecialcharsbx($m('BELVEB_FOOTER_THEMES')) ?></a>
        <a href="#"><?= htmlspecialcharsbx($m('BELVEB_FOOTER_PRIVACY')) ?></a>
    </div>
</footer>
</div>
</div>
</body>
</html>
