<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
    </main>
</div>
<footer class="site-footer">
    <div class="site-footer-main">
        <div>
            <span class="logo-frame h-[85px] w-[125px]">
                <img src="<?= belvebTemplateImage('logo-footer.png') ?>" alt="<?= GetMessage('BELVEB_FOOTER_LOGO_ALT') ?>">
            </span>
            <p class="mt-[31px] text-[15px] leading-[12px] tracking-[-0.18px]"><?= GetMessage('BELVEB_FOOTER_COMPANY') ?></p>
            <p class="mt-[17px] text-[15px] leading-[12px] tracking-[-0.18px]"><?= GetMessage('BELVEB_FOOTER_ADDRESS') ?></p>
        </div>
        <div class="pt-[41px]">
            <p class="font-support text-[20px] leading-normal font-semibold"><?= GetMessage('BELVEB_FOOTER_SUPPORT') ?></p>
            <p class="mt-[9px] flex items-center gap-[9px]">
                <img src="<?= belvebTemplateImage('icon-phone.svg') ?>" width="16" height="16" alt="">
                <a class="font-support text-[13px] leading-[30px] whitespace-nowrap" href="tel:+375172156115"><?= GetMessage('BELVEB_FOOTER_PHONE') ?></a>
            </p>
            <p class="flex items-center gap-[10px]">
                <img src="<?= belvebTemplateImage('icon-phone.svg') ?>" width="16" height="16" alt="">
                <span class="font-support text-[13px] leading-[30px] whitespace-nowrap"><?= GetMessage('BELVEB_FOOTER_SHORT_PHONE') ?></span>
            </p>
        </div>
    </div>
    <div class="site-footer-bar">
        <span><?= GetMessage('BELVEB_FOOTER_COPYRIGHT') ?></span>
        <?php
        $APPLICATION->IncludeComponent('bitrix:menu', 'footer', [
            'ROOT_MENU_TYPE' => 'bottom',
            'MAX_LEVEL' => '1',
            'CHILD_MENU_TYPE' => 'bottom',
            'USE_EXT' => 'N',
            'DELAY' => 'N',
            'ALLOW_MULTI_SELECT' => 'N',
            'MENU_CACHE_TYPE' => 'A',
            'MENU_CACHE_TIME' => '3600',
            'MENU_CACHE_USE_GROUPS' => 'Y',
            'MENU_CACHE_GET_VARS' => [],
        ], false);
        ?>
    </div>
</footer>
</div>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/toast.php'; ?>
</body>
</html>
