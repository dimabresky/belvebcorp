<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
/** @var CBitrixComponentTemplate $this */

$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/core.js');

$document = is_array($arResult['DOCUMENT'] ?? null) ? $arResult['DOCUMENT'] : null;
$employee = is_array($arResult['EMPLOYEE'] ?? null) ? $arResult['EMPLOYEE'] : [];
$sections = is_array($arResult['SECTIONS'] ?? null) ? $arResult['SECTIONS'] : [];
$regions = is_array($arResult['REGIONS'] ?? null) ? $arResult['REGIONS'] : [];
$lists = is_array($arResult['LISTS'] ?? null) ? $arResult['LISTS'] : [];
$choices = is_array($arResult['CHOICES'] ?? null) ? $arResult['CHOICES'] : [];
$images = $this->GetFolder() . '/images';
$employeeValue = [
    'employee_name' => (string) ($employee['name'] ?? ''),
    'employee_number' => (string) ($employee['number'] ?? ''),
    'employee_position' => (string) ($employee['position'] ?? ''),
];
$preset = [];
$profileDepartment = mb_strtolower(trim((string) ($employee['department'] ?? '')));
foreach ($lists['employee_department'] ?? [] as $item) {
    if ($profileDepartment !== '' && mb_strtolower((string) $item['label']) === $profileDepartment) {
        $preset['employee_department'] = (string) $item['code'];
    }
}
$placeholder = [
    'client_unp' => 'BELVEB_MOTIVATION_UNP_PLACEHOLDER',
    'contact_person' => 'BELVEB_MOTIVATION_PERSON_PLACEHOLDER',
    'contact_phone' => 'BELVEB_MOTIVATION_PHONE_PLACEHOLDER',
    'manager_name' => 'BELVEB_MOTIVATION_MANAGER_PLACEHOLDER',
];
$listPlaceholder = [
    'employee_department' => 'BELVEB_MOTIVATION_DEPARTMENT_PLACEHOLDER',
    'product' => 'BELVEB_MOTIVATION_PRODUCT_PLACEHOLDER',
    'office' => 'BELVEB_MOTIVATION_OFFICE_PLACEHOLDER',
];
$hint = [
    'client_unp' => 'BELVEB_MOTIVATION_UNP_HINT',
    'contact_phone' => 'BELVEB_MOTIVATION_PHONE_HINT',
    'manager_name' => 'BELVEB_MOTIVATION_MANAGER_HINT',
];
?>
<div
    class="motivation"
    data-motivation
    data-user="<?= (int) ($arResult['USER_ID'] ?? 0) ?>"
    data-signed="<?= htmlspecialcharsbx((string) ($arResult['SIGNED'] ?? '')) ?>"
>
    <?php if ($document !== null) { ?>
        <section class="motivation-file">
            <div class="motivation-file__main">
                <span class="motivation-file__icon">
                    <img src="<?= htmlspecialcharsbx($images) ?>/file.svg" width="45" height="60" alt="">
                    <span class="motivation-file__tag">PDF</span>
                </span>
                <span class="motivation-file__text">
                    <span class="motivation-file__caption"><?= GetMessage('BELVEB_MOTIVATION_DOC_CAPTION') ?></span>
                    <span class="motivation-file__title"><?= GetMessage('BELVEB_MOTIVATION_DOC_TITLE') ?></span>
                    <span class="motivation-file__size"><?= htmlspecialcharsbx((string) $document['size']) ?></span>
                </span>
            </div>
            <span class="motivation-file__actions">
                <a class="motivation-file__button" data-motivation-open href="<?= htmlspecialcharsbx((string) $document['src']) ?>" target="_blank" rel="noopener">
                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true"><path d="M14 4L4 15M14 13.1667V4H5.66667" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <?= GetMessage('BELVEB_MOTIVATION_OPEN') ?>
                </a>
                <a class="motivation-file__button" href="<?= htmlspecialcharsbx((string) $document['src']) ?>" download>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6.5 21.5H20.5M13.5 3.5V17.5M7.66667 12.5L13.5 17.5L19.3333 12.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <?= GetMessage('BELVEB_MOTIVATION_DOWNLOAD') ?>
                </a>
            </span>
        </section>
    <?php } ?>

    <form class="motivation-layout" data-motivation-form novalidate>
        <aside class="motivation-progress" data-motivation-sidebar>
            <h2 class="motivation-progress__title"><?= GetMessage('BELVEB_MOTIVATION_PROGRESS') ?></h2>
            <div class="motivation-progress__bar" aria-hidden="true"><span data-motivation-side-bar></span></div>
            <p class="motivation-progress__count" data-motivation-side-count></p>
            <ol class="motivation-progress__steps">
                <?php foreach ($sections as $index => $section) { ?>
                    <li data-motivation-step="<?= htmlspecialcharsbx((string) $section['code']) ?>">
                        <span class="motivation-progress__badge" data-motivation-badge><?= (int) $index + 1 ?></span>
                        <span class="motivation-progress__step-text">
                            <span class="motivation-progress__name"><?= htmlspecialcharsbx((string) $section['title']) ?></span>
                            <span class="motivation-progress__step-count" data-motivation-step-count></span>
                        </span>
                    </li>
                <?php } ?>
            </ol>
        </aside>

        <div class="motivation-main">
            <header class="motivation-main__intro">
                <h2><?= GetMessage('BELVEB_MOTIVATION_FORM_TITLE') ?></h2>
                <p><?= GetMessage('BELVEB_MOTIVATION_FORM_LEAD') ?></p>
            </header>

            <?php foreach ($sections as $index => $section) { ?>
                <section class="motivation-section" data-motivation-section="<?= htmlspecialcharsbx((string) $section['code']) ?>">
                    <header class="motivation-section__head">
                        <span class="motivation-section__badge" data-motivation-section-badge><?= (int) $index + 1 ?></span>
                        <span class="motivation-section__titles">
                            <h3><?= htmlspecialcharsbx((string) $section['title']) ?></h3>
                            <p><?= htmlspecialcharsbx((string) $section['note']) ?></p>
                        </span>
                        <span class="motivation-section__status" data-motivation-section-status></span>
                    </header>
                    <div class="motivation-fields motivation-fields--<?= htmlspecialcharsbx((string) $section['code']) ?>">
                        <?php foreach ($section['fields'] as $field) {
                            $code = (string) $field['code'];
                            $required = !empty($field['required']);
                            $mark = $required ? '<span class="motivation-field__mark">*</span>' : '';
                            ?>
                            <div
                                class="motivation-field motivation-field--<?= htmlspecialcharsbx($code) ?>"
                                data-motivation-field="<?= htmlspecialcharsbx($code) ?>"
                                data-required="<?= $required ? '1' : '0' ?>"
                                data-type="<?= htmlspecialcharsbx((string) $field['type']) ?>"
                            >
                                <?php if ($field['type'] === 'readonly') { ?>
                                    <span class="motivation-field__label"><?= htmlspecialcharsbx((string) $field['label']) ?><?= $mark ?></span>
                                    <span class="motivation-field__value" data-value="<?= htmlspecialcharsbx($employeeValue[$code] ?? '') ?>"><?= htmlspecialcharsbx($employeeValue[$code] ?? '') ?></span>
                                <?php } elseif ($field['type'] === 'city') { ?>
                                    <label class="motivation-field__label" for="motivation-city"><?= htmlspecialcharsbx((string) $field['label']) ?><?= $mark ?></label>
                                    <div class="motivation-select" data-motivation-picker>
                                        <button type="button" class="motivation-select__button" id="motivation-city" aria-haspopup="listbox" aria-expanded="false" aria-controls="motivation-city-menu">
                                            <span class="motivation-select__value is-placeholder"><?= GetMessage('BELVEB_MOTIVATION_CITY_PLACEHOLDER') ?></span>
                                            <span class="motivation-select__chevron" aria-hidden="true"></span>
                                        </button>
                                        <div class="motivation-select__menu" id="motivation-city-menu" role="listbox" hidden>
                                            <div class="motivation-select__search">
                                                <input type="search" placeholder="<?= GetMessage('BELVEB_MOTIVATION_CITY_SEARCH') ?>" maxlength="100" autocomplete="off" data-motivation-search>
                                            </div>
                                            <?php foreach ($regions as $region) { ?>
                                                <div class="motivation-select__region">
                                                    <p class="motivation-select__group"><?= htmlspecialcharsbx((string) $region['name']) ?></p>
                                                    <?php foreach ($region['cities'] as $city) { ?>
                                                        <button type="button" role="option" class="motivation-select__option" data-value="<?= htmlspecialcharsbx((string) $city['name']) ?>" aria-selected="false"><?= htmlspecialcharsbx((string) $city['name']) ?></button>
                                                    <?php } ?>
                                                </div>
                                            <?php } ?>
                                        </div>
                                        <input type="hidden" name="client_city" data-motivation-city value="" data-placeholder="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_MOTIVATION_CITY_PLACEHOLDER')) ?>">
                                    </div>
                                <?php } elseif ($field['type'] === 'list') {
                                    $selected = (string) ($preset[$code] ?? '');
                                    $selectedLabel = '';
                                    foreach ($lists[$code] ?? [] as $item) {
                                        if ((string) $item['code'] === $selected) {
                                            $selectedLabel = (string) $item['label'];
                                        }
                                    }
                                    $listHint = (string) GetMessage($listPlaceholder[$code] ?? 'BELVEB_MOTIVATION_OFFICE_PLACEHOLDER');
                                    ?>
                                    <label class="motivation-field__label" for="motivation-<?= htmlspecialcharsbx($code) ?>"><?= htmlspecialcharsbx((string) $field['label']) ?><?= $mark ?></label>
                                    <div class="motivation-select" data-motivation-picker>
                                        <button type="button" class="motivation-select__button" id="motivation-<?= htmlspecialcharsbx($code) ?>" aria-haspopup="listbox" aria-expanded="false" aria-controls="motivation-<?= htmlspecialcharsbx($code) ?>-menu">
                                            <span class="motivation-select__value<?= $selectedLabel === '' ? ' is-placeholder' : '' ?>"><?= htmlspecialcharsbx($selectedLabel !== '' ? $selectedLabel : $listHint) ?></span>
                                            <span class="motivation-select__chevron" aria-hidden="true"></span>
                                        </button>
                                        <div class="motivation-select__menu" id="motivation-<?= htmlspecialcharsbx($code) ?>-menu" role="listbox" hidden>
                                            <div class="motivation-select__search">
                                                <input type="search" placeholder="<?= GetMessage('BELVEB_MOTIVATION_CITY_SEARCH') ?>" maxlength="100" autocomplete="off" data-motivation-search>
                                            </div>
                                            <?php foreach ($lists[$code] ?? [] as $item) { ?>
                                                <button type="button" role="option" class="motivation-select__option<?= (string) $item['code'] === $selected ? ' is-current' : '' ?>" data-value="<?= htmlspecialcharsbx((string) $item['code']) ?>" aria-selected="<?= (string) $item['code'] === $selected ? 'true' : 'false' ?>"><?= htmlspecialcharsbx((string) $item['label']) ?></button>
                                            <?php } ?>
                                        </div>
                                        <input type="hidden" name="<?= htmlspecialcharsbx($code) ?>" value="<?= htmlspecialcharsbx($selected) ?>" data-initial="<?= htmlspecialcharsbx($selected) ?>" data-placeholder="<?= htmlspecialcharsbx($listHint) ?>">
                                    </div>
                                <?php } elseif ($field['type'] === 'choice') { ?>
                                    <span class="motivation-field__label"><?= htmlspecialcharsbx((string) $field['label']) ?><?= $mark ?></span>
                                    <span class="motivation-choices" data-motivation-choices="<?= htmlspecialcharsbx($code) ?>">
                                        <?php foreach ($choices[$code] ?? [] as $choice) { ?>
                                            <button type="button" class="motivation-choice" data-value="<?= htmlspecialcharsbx((string) $choice['code']) ?>" aria-pressed="false"><?= htmlspecialcharsbx((string) $choice['label']) ?></button>
                                        <?php } ?>
                                    </span>
                                <?php } else { ?>
                                    <label class="motivation-field__label" for="motivation-<?= htmlspecialcharsbx($code) ?>">
                                        <?= htmlspecialcharsbx((string) $field['label']) ?><?= $mark ?>
                                    </label>
                                    <input
                                        id="motivation-<?= htmlspecialcharsbx($code) ?>"
                                        class="motivation-input"
                                        type="text"
                                        name="<?= htmlspecialcharsbx($code) ?>"
                                        maxlength="<?= $code === 'client_unp' ? '9' : '150' ?>"
                                        <?= $code === 'client_unp' ? 'inputmode="numeric" pattern="[0-9]*" data-motivation-unp' : '' ?>
                                        <?= $code === 'contact_phone' ? 'inputmode="numeric"' : '' ?>
                                        placeholder="<?= htmlspecialcharsbx((string) GetMessage($placeholder[$code] ?? '')) ?>"
                                        autocomplete="off"
                                    >
                                <?php } ?>
                                <?php if (isset($hint[$code])) { ?>
                                    <span class="motivation-field__hint"><?= GetMessage($hint[$code]) ?></span>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                </section>
            <?php } ?>

            <div class="motivation-submit-slot">
            <div class="motivation-submit">
                <div class="motivation-submit__meter">
                    <p data-motivation-total></p>
                    <span class="motivation-submit__bar" aria-hidden="true"><span data-motivation-total-bar></span></span>
                </div>
                <button type="button" class="motivation-submit__draft" data-motivation-draft><?= GetMessage('BELVEB_MOTIVATION_DRAFT') ?></button>
                <button type="submit" class="motivation-submit__send" data-motivation-send>
                    <span data-motivation-send-label><?= GetMessage('BELVEB_MOTIVATION_SUBMIT') ?></span>
                </button>
                <p class="motivation-submit__note" data-motivation-note hidden></p>
            </div>
            </div>
        </div>
    </form>
</div>
<script>
    window.BelvebMotivationText = {
        ready: <?= json_encode((string) GetMessage('BELVEB_MOTIVATION_READY'), JSON_UNESCAPED_UNICODE) ?>,
        of: <?= json_encode((string) GetMessage('BELVEB_MOTIVATION_OF'), JSON_UNESCAPED_UNICODE) ?>,
        filled: <?= json_encode((string) GetMessage('BELVEB_MOTIVATION_FILLED'), JSON_UNESCAPED_UNICODE) ?>,
        draftSaved: <?= json_encode((string) GetMessage('BELVEB_MOTIVATION_DRAFT_SAVED'), JSON_UNESCAPED_UNICODE) ?>,
        sent: <?= json_encode((string) GetMessage('BELVEB_MOTIVATION_SENT'), JSON_UNESCAPED_UNICODE) ?>,
        sending: <?= json_encode((string) GetMessage('BELVEB_MOTIVATION_SENDING'), JSON_UNESCAPED_UNICODE) ?>,
        invalid: <?= json_encode((string) GetMessage('BELVEB_MOTIVATION_CHECK'), JSON_UNESCAPED_UNICODE) ?>,
        officeLocked: <?= json_encode((string) GetMessage('BELVEB_MOTIVATION_OFFICE_LOCKED'), JSON_UNESCAPED_UNICODE) ?>,
        officePlaceholder: <?= json_encode((string) GetMessage('BELVEB_MOTIVATION_OFFICE_PLACEHOLDER'), JSON_UNESCAPED_UNICODE) ?>,
        check: <?= json_encode($images . '/check.svg') ?>
    };
</script>
