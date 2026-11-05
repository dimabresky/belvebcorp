<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$items = [];
foreach (\Belveb\Landing\Values::rows($data['items'] ?? [], 20) as $row) {
    $question = \Belveb\Landing\Values::text($row['question'] ?? '', 200);
    $answer = \Belveb\Landing\Values::text($row['answer'] ?? '', 4000);
    if ($question === '' && $answer === '') {
        continue;
    }
    $items[] = ['QUESTION' => $question, 'ANSWER' => $answer];
}
if ($items === []) {
    return;
}
?>
<section class="mt-10 flex flex-col gap-2" data-belveb-faq data-belveb-faq-open="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_FAQ_OPEN')) ?>" data-belveb-faq-close="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_FAQ_CLOSE')) ?>">
    <?php foreach ($items as $index => $item) {
        $open = $index === 0 && $item['ANSWER'] !== '';
        ?>
        <article class="rounded-[32px] bg-[#e9ecff] p-4 sm:p-8" data-belveb-faq-item>
            <button class="flex w-full cursor-pointer items-center justify-between gap-4 text-left" type="button" data-belveb-faq-toggle aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-label="<?= htmlspecialcharsbx((string) GetMessage($open ? 'BELVEB_LANDING_FAQ_CLOSE' : 'BELVEB_LANDING_FAQ_OPEN')) ?>">
                <span class="min-w-0 break-words text-[22px] font-bold leading-[30px] text-[#0d0c54] sm:text-[25px]"><?= htmlspecialcharsbx($item['QUESTION']) ?></span>
                <span class="flex size-[30px] shrink-0 items-center justify-center rounded-full bg-[#6177F3] text-white transition-all duration-[.3s]">
                    <svg class="<?= $open ? 'hidden' : '' ?>" data-belveb-faq-plus xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 30 30" fill="none" aria-hidden="true">
                        <path d="M7.8125 15.9375C7.54688 15.9375 7.32427 15.8476 7.14469 15.6678C6.9649 15.488 6.875 15.2653 6.875 14.9997C6.875 14.7339 6.9649 14.5112 7.14469 14.3319C7.32427 14.1523 7.54688 14.0625 7.8125 14.0625H22.1875C22.4531 14.0625 22.6757 14.1524 22.8553 14.3322C23.0351 14.512 23.125 14.7347 23.125 15.0003C23.125 15.2661 23.0351 15.4888 22.8553 15.6681C22.6757 15.8477 22.4531 15.9375 22.1875 15.9375H7.8125Z" fill="white"/>
                        <path d="M15.9375 22.1875C15.9375 22.4531 15.8476 22.6757 15.6678 22.8553C15.488 23.0351 15.2653 23.125 14.9997 23.125C14.7339 23.125 14.5112 23.0351 14.3319 22.8553C14.1523 22.6757 14.0625 22.4531 14.0625 22.1875V7.8125C14.0625 7.5469 14.1524 7.3243 14.3322 7.1447C14.512 6.9649 14.7347 6.875 15.0003 6.875C15.2661 6.875 15.4888 6.9649 15.6681 7.1447C15.8477 7.3243 15.9375 7.5469 15.9375 7.8125V22.1875Z" fill="white"/>
                    </svg>
                    <svg class="<?= $open ? '' : 'hidden' ?>" data-belveb-faq-minus xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 30 30" fill="none" aria-hidden="true">
                        <path d="M7.8125 15.9375C7.54688 15.9375 7.32427 15.8476 7.14469 15.6678C6.9649 15.488 6.875 15.2653 6.875 14.9997C6.875 14.7339 6.9649 14.5112 7.14469 14.3319C7.32427 14.1523 7.54688 14.0625 7.8125 14.0625H22.1875C22.4531 14.0625 22.6757 14.1524 22.8553 14.3322C23.0351 14.512 23.125 14.7347 23.125 15.0003C23.125 15.2661 23.0351 15.4888 22.8553 15.6681C22.6757 15.8477 22.4531 15.9375 22.1875 15.9375H7.8125Z" fill="white"/>
                    </svg>
                </span>
            </button>
            <?php if ($item['ANSWER'] !== '') { ?>
                <div class="grid transition-all duration-[.3s] <?= $open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]' ?>" data-belveb-faq-panel>
                    <div class="overflow-hidden">
                        <p class="pt-4 text-[18px] leading-[23px] whitespace-pre-line text-[#333740] sm:text-[20px]"><?= htmlspecialcharsbx($item['ANSWER']) ?></p>
                    </div>
                </div>
            <?php } ?>
        </article>
    <?php } ?>
</section>
