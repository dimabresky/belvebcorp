<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Surveys\Catalog;

/** @var array $arResult */

$word = static function (int $count, string $one, string $few, string $many): string {
    return $count . ' ' . Catalog::plural($count, $one, $few, $many);
};

$icon = static function (string $name): string {
    $paths = [
        'calendar' => '<rect x="3.5" y="5" width="18" height="16" rx="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M3.5 10h18M8 3.5v4M17 3.5v4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
        'time' => '<circle cx="12.5" cy="13" r="8" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M12.5 9.5V13l2.5 2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
        'document' => '<path d="M7 3.5h7l4.5 4.5V21.5H7z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M14 3.5V8h4.5M9.5 13h6M9.5 16.5h6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
        'people' => '<circle cx="9" cy="9" r="2.4" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="16" cy="10" r="2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M4.5 18.5c.6-2.6 2.4-4 4.5-4s3.9 1.4 4.5 4M13 14.6c1.3-.4 2.6-.2 3.6.6 1 .8 1.6 2 1.9 3.3" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
        'chart' => '<path d="M4 19.5h17" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M7 16.5v-4M12.5 16.5v-8M18 16.5V7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
    ];
    if (!isset($paths[$name])) {
        return '';
    }

    return '<svg class="belveb-surveys__icon" viewBox="0 0 25 25" width="25" height="25" aria-hidden="true">' . $paths[$name] . '</svg>';
};

$mode = (string) ($arResult['MODE'] ?? '');
if ($mode === 'unavailable') {
    echo '<p class="belveb-surveys__note">' . htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_UNAVAILABLE')) . '</p>';
    return;
}
if ($mode === 'missing') {
    echo '<p class="belveb-surveys__note">' . htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_MISSING')) . '</p>';
    return;
}
if ($mode === 'upcoming') {
    echo '<p class="belveb-surveys__note">' . htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_UPCOMING')) . '</p>';
    return;
}

if ($mode === 'list') {
    $tab = (string) ($arResult['TAB'] ?? 'active');
    $pageUrl = static function (int $page) use ($tab): string {
        $query = [];
        if ($tab === 'done') {
            $query['tab'] = 'done';
        }
        if ($page > 1) {
            $query['PAGEN_1'] = $page;
        }
        $built = http_build_query($query);

        return '/surveys/' . ($built !== '' ? '?' . $built : '');
    };
    ?>
    <div class="belveb-surveys" data-surveys-list>
        <div class="belveb-surveys__tabs" role="tablist">
            <a class="belveb-surveys__tab<?= $tab === 'active' ? ' is-current' : '' ?>" href="/surveys/"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_TAB_ACTIVE')) ?></a>
            <a class="belveb-surveys__tab<?= $tab === 'done' ? ' is-current' : '' ?>" href="/surveys/?tab=done"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_TAB_DONE')) ?></a>
        </div>
        <?php if (($arResult['ITEMS'] ?? []) === []) { ?>
            <p class="belveb-surveys__empty"><?= htmlspecialcharsbx((string) GetMessage($tab === 'done' ? 'BELVEB_SURVEYS_EMPTY_DONE' : 'BELVEB_SURVEYS_EMPTY_ACTIVE')) ?></p>
        <?php } else { ?>
            <div class="belveb-surveys__grid">
                <?php foreach ($arResult['ITEMS'] as $item) {
                    $status = (string) $item['STATUS'];
                    $statusCode = $status === 'finished' ? 'BELVEB_SURVEYS_STATUS_DONE' : 'BELVEB_SURVEYS_STATUS_ACTIVE';
                    $badge = $status === 'finished' ? 'finished' : 'active';
                    ?>
                    <article class="belveb-surveys__card">
                        <div class="belveb-surveys__body">
                            <span class="belveb-surveys__badge is-<?= htmlspecialcharsbx($badge) ?>"><?= htmlspecialcharsbx((string) GetMessage($statusCode)) ?></span>
                            <p class="belveb-surveys__dates"><?= $icon('calendar') ?><span><?= htmlspecialcharsbx((string) $item['DATES']) ?></span></p>
                            <h2 class="belveb-surveys__title"><?= htmlspecialcharsbx((string) $item['TITLE']) ?></h2>
                            <hr class="belveb-surveys__rule">
                            <p class="belveb-surveys__meta">
                                <?php if ($status === 'finished') { ?>
                                    <span class="belveb-surveys__fact"><?= $icon('people') ?><span><?= htmlspecialcharsbx($word((int) $item['ANSWERS'], (string) GetMessage('BELVEB_SURVEYS_ANSWER_1'), (string) GetMessage('BELVEB_SURVEYS_ANSWER_2'), (string) GetMessage('BELVEB_SURVEYS_ANSWER_5'))) ?></span></span>
                                    <span class="belveb-surveys__fact"><?= $icon('chart') ?><span><?= (int) $item['PERCENT'] ?>% <?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_PART')) ?></span></span>
                                <?php } else { ?>
                                    <span class="belveb-surveys__fact"><?= $icon('time') ?><span><?= htmlspecialcharsbx(str_replace('#N#', (string) (int) $item['MINUTES'], (string) GetMessage('BELVEB_SURVEYS_MINUTES'))) ?></span></span>
                                    <span class="belveb-surveys__fact"><?= $icon('document') ?><span><?= htmlspecialcharsbx($word((int) $item['QUESTIONS'], (string) GetMessage('BELVEB_SURVEYS_QUESTION_1'), (string) GetMessage('BELVEB_SURVEYS_QUESTION_2'), (string) GetMessage('BELVEB_SURVEYS_QUESTION_5'))) ?></span></span>
                                <?php } ?>
                            </p>
                        </div>
                        <?php if ($status === 'passed') { ?>
                            <button type="button" class="belveb-surveys__go is-disabled" disabled aria-disabled="true"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_STATUS_PASSED')) ?></button>
                        <?php } else {
                            $label = 'BELVEB_SURVEYS_TAKE';
                            $goClass = 'belveb-surveys__go';
                            if ($status === 'finished') {
                                $label = 'BELVEB_SURVEYS_RESULTS';
                            } elseif (!empty($item['DRAFT'])) {
                                $label = 'BELVEB_SURVEYS_CONTINUE';
                                $goClass .= ' is-draft';
                            }
                            ?>
                            <a class="<?= htmlspecialcharsbx($goClass) ?>" href="<?= htmlspecialcharsbx((string) $item['URL']) ?>"><?= htmlspecialcharsbx((string) GetMessage($label)) ?></a>
                        <?php } ?>
                    </article>
                <?php } ?>
            </div>
            <?php
            $current = (int) ($arResult['PAGE'] ?? 1);
            $count = (int) ($arResult['PAGES'] ?? 1);
            if ($count > 1) {
                $pages = [1, $count, $current - 1, $current, $current + 1];
                $pages = array_values(array_unique(array_filter($pages, static function (int $page) use ($count): bool {
                    return $page >= 1 && $page <= $count;
                })));
                sort($pages);
                ?>
                <nav class="belveb-surveys__pager" aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_PAGER')) ?>">
                    <?php if ($current > 1) { ?>
                        <a href="<?= htmlspecialcharsbx($pageUrl($current - 1)) ?>" aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_PAGER_PREV')) ?>">&lsaquo;</a>
                    <?php } ?>
                    <?php
                    $previous = 0;
                    foreach ($pages as $page) {
                        if ($previous > 0 && $page - $previous > 1) {
                            echo '<span>…</span>';
                        }
                        if ($page === $current) {
                            echo '<span class="is-current">' . $page . '</span>';
                        } else {
                            echo '<a href="' . htmlspecialcharsbx($pageUrl($page)) . '">' . $page . '</a>';
                        }
                        $previous = $page;
                    }
                    ?>
                    <?php if ($current < $count) { ?>
                        <a href="<?= htmlspecialcharsbx($pageUrl($current + 1)) ?>" aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_PAGER_NEXT')) ?>">&rsaquo;</a>
                    <?php } ?>
                </nav>
            <?php } ?>
        <?php } ?>
    </div>
    <?php
    return;
}

if ($mode === 'form') {
    $formError = (string) ($arResult['ERROR'] ?? '');
    $errorText = '';
    if ($formError === 'empty') {
        $errorText = (string) GetMessage('BELVEB_SURVEYS_EMPTY_FORM');
    } elseif ($formError === 'failed') {
        $errorText = (string) GetMessage('BELVEB_SURVEYS_FAILED');
    }
    ?>
    <form class="belveb-surveys" method="post" action="<?= htmlspecialcharsbx('/surveys/' . (int) $arResult['ID'] . '/') ?>" data-survey-form data-failed="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_FAILED')) ?>" novalidate>
        <?= bitrix_sessid_post() ?>
        <?php if ((string) ($arResult['NOTICE'] ?? '') === 'saved') { ?>
            <p class="belveb-surveys__notice" role="status"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_SAVED')) ?></p>
        <?php } ?>
        <?php if ($errorText !== '') { ?>
            <p class="belveb-surveys__alert" role="alert"><?= htmlspecialcharsbx($errorText) ?></p>
        <?php } ?>
        <div class="belveb-surveys__questions">
            <?php foreach ($arResult['QUESTIONS'] as $question) {
                $type = (string) $question['TYPE'];
                $required = !empty($question['REQUIRED']);
                $invalid = (string) ($question['ERROR'] ?? '') === 'required';
                ?>
                <fieldset class="belveb-surveys__question<?= $invalid ? ' is-invalid' : '' ?>" data-question="<?= (int) $question['ID'] ?>"<?= $required ? ' data-required' : '' ?> data-type="<?= htmlspecialcharsbx($type) ?>">
                    <legend class="belveb-surveys__question-title">
                        <span class="belveb-surveys__question-text"><?= htmlspecialcharsbx((string) $question['TEXT']) ?><?php if ($required) { ?> <span class="belveb-surveys__star" aria-hidden="true">*</span><?php } ?></span>
                    </legend>
                    <?php if ($type === 'radio' || $type === 'checkbox') { ?>
                        <p class="belveb-surveys__hint"><?= htmlspecialcharsbx((string) GetMessage($type === 'radio' ? 'BELVEB_SURVEYS_HINT_ONE' : 'BELVEB_SURVEYS_HINT_MANY')) ?></p>
                        <div class="belveb-surveys__options">
                            <?php foreach ($question['ANSWERS'] as $answer) {
                                $field = $type === 'radio'
                                    ? 'vote_radio_' . (int) $question['ID']
                                    : 'vote_checkbox_' . (int) $question['ID'] . '[]';
                                ?>
                                <label class="belveb-surveys__option">
                                    <input type="<?= $type === 'radio' ? 'radio' : 'checkbox' ?>" name="<?= htmlspecialcharsbx($field) ?>" value="<?= (int) $answer['ID'] ?>"<?= !empty($answer['CHECKED']) ? ' checked' : '' ?>>
                                    <span class="belveb-surveys__mark<?= $type === 'checkbox' ? ' is-check' : '' ?>"></span>
                                    <span class="belveb-surveys__option-text"><?= htmlspecialcharsbx((string) $answer['TEXT']) ?></span>
                                </label>
                            <?php } ?>
                        </div>
                    <?php } elseif ($type === 'dropdown' || $type === 'multiselect') { ?>
                        <p class="belveb-surveys__hint"><?= htmlspecialcharsbx((string) GetMessage($type === 'dropdown' ? 'BELVEB_SURVEYS_HINT_ONE' : 'BELVEB_SURVEYS_HINT_MANY')) ?></p>
                        <select class="belveb-surveys__select" name="<?= $type === 'dropdown' ? 'vote_dropdown_' . (int) $question['ID'] : 'vote_multiselect_' . (int) $question['ID'] . '[]' ?>"<?= $type === 'multiselect' ? ' multiple' : '' ?>>
                            <?php if ($type === 'dropdown') { ?>
                                <option value=""><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_PLACEHOLDER')) ?></option>
                            <?php } ?>
                            <?php foreach ($question['ANSWERS'] as $answer) { ?>
                                <option value="<?= (int) $answer['ID'] ?>"<?= !empty($answer['CHECKED']) ? ' selected' : '' ?>><?= htmlspecialcharsbx((string) $answer['TEXT']) ?></option>
                            <?php } ?>
                        </select>
                    <?php } ?>
                    <?php foreach ($question['TEXT_FIELDS'] as $field) {
                        $label = (string) $field['TEXT'];
                        $name = ($field['KIND'] === 'line' ? 'vote_field_' : 'vote_memo_') . (int) $field['ID'];
                        ?>
                        <?php if ($label !== '' && $label !== 'Ответ') { ?>
                            <p class="belveb-surveys__hint"><?= htmlspecialcharsbx($label) ?></p>
                        <?php } ?>
                        <?php if ($field['KIND'] === 'line') { ?>
                            <input class="belveb-surveys__field belveb-surveys__line" type="text" name="<?= htmlspecialcharsbx($name) ?>" value="<?= htmlspecialcharsbx((string) $field['VALUE']) ?>" placeholder="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_PLACEHOLDER')) ?>">
                        <?php } else { ?>
                            <textarea class="belveb-surveys__field" name="<?= htmlspecialcharsbx($name) ?>" placeholder="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_PLACEHOLDER')) ?>"><?= htmlspecialcharsbx((string) $field['VALUE']) ?></textarea>
                        <?php } ?>
                    <?php } ?>
                    <p class="belveb-surveys__error"<?= $invalid ? '' : ' hidden' ?>><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_REQUIRED')) ?></p>
                </fieldset>
            <?php } ?>
        </div>
        <div class="belveb-surveys__actions">
            <button class="belveb-surveys__save" type="submit" name="survey_action" value="save"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_SAVE')) ?></button>
            <button class="belveb-surveys__go belveb-surveys__send" type="submit" name="survey_action" value="send"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_SEND')) ?></button>
        </div>
    </form>
    <div class="belveb-surveys__popup" data-survey-confirm hidden>
        <div class="belveb-surveys__dialog" role="dialog" aria-modal="true" aria-labelledby="survey-confirm-title" aria-describedby="survey-confirm-text">
            <div class="belveb-surveys__confirm-copy">
                <p class="belveb-surveys__confirm-title" id="survey-confirm-title"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_CONFIRM_TITLE')) ?></p>
                <p class="belveb-surveys__confirm-text" id="survey-confirm-text"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_CONFIRM_TEXT')) ?></p>
            </div>
            <div class="belveb-surveys__confirm-actions">
                <button class="belveb-surveys__confirm-cancel" type="button" data-survey-cancel><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_CANCEL')) ?></button>
                <button class="belveb-surveys__confirm-send" type="button" data-survey-confirm-send><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_SEND')) ?></button>
            </div>
        </div>
    </div>
    <template id="belveb-survey-thanks">
        <section class="belveb-surveys belveb-surveys__thanks">
            <div class="belveb-surveys__thanks-mark">
                <img src="<?= htmlspecialcharsbx($this->GetFolder() . '/images/thanks-halo.svg') ?>" width="140" height="140" alt="">
                <img class="belveb-surveys__thanks-check" src="<?= htmlspecialcharsbx($this->GetFolder() . '/images/thanks-check.svg') ?>" width="114" height="114" alt="">
            </div>
            <div class="belveb-surveys__thanks-copy">
                <p class="belveb-surveys__thanks-title"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_THANKS_TITLE')) ?></p>
                <p class="belveb-surveys__thanks-text"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_THANKS_TEXT')) ?></p>
            </div>
            <div class="belveb-surveys__thanks-actions">
                <a class="belveb-surveys__thanks-back" href="/surveys/"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_BACK')) ?></a>
                <a class="belveb-surveys__thanks-home" href="/"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_HOME')) ?></a>
            </div>
        </section>
    </template>
    <?php
    return;
}

if ($mode !== 'result') {
    return;
}
?>
<div class="belveb-surveys">
    <div class="belveb-surveys__head">
        <h2 class="belveb-surveys__name"><?= htmlspecialcharsbx((string) $arResult['TITLE']) ?></h2>
        <p class="belveb-surveys__stats">
            <span class="belveb-surveys__fact"><?= $icon('people') ?><span><?= htmlspecialcharsbx($word((int) $arResult['ANSWERS'], (string) GetMessage('BELVEB_SURVEYS_ANSWER_1'), (string) GetMessage('BELVEB_SURVEYS_ANSWER_2'), (string) GetMessage('BELVEB_SURVEYS_ANSWER_5'))) ?></span></span>
            <span class="belveb-surveys__fact"><?= $icon('chart') ?><span><?= (int) $arResult['PERCENT'] ?>% <?= htmlspecialcharsbx((string) GetMessage('BELVEB_SURVEYS_PART')) ?></span></span>
        </p>
    </div>
    <div class="belveb-surveys__questions">
        <?php foreach ($arResult['QUESTIONS'] as $question) { ?>
            <section class="belveb-surveys__result">
                <h3 class="belveb-surveys__result-title">
                    <?= htmlspecialcharsbx((string) $question['TEXT']) ?>
                    <?php if (!empty($question['REQUIRED'])) { ?><span class="belveb-surveys__star" aria-hidden="true">*</span><?php } ?>
                </h3>
                <?php if ($question['ANSWERS'] !== []) { ?>
                    <div class="belveb-surveys__result-body">
                        <?php foreach ($question['ANSWERS'] as $answer) { ?>
                            <p class="belveb-surveys__choice"><?= htmlspecialcharsbx((string) $answer['TEXT']) ?></p>
                            <div class="belveb-surveys__scale">
                                <div class="belveb-surveys__track" aria-hidden="true"><div class="belveb-surveys__fill" style="--fill: <?= (int) $answer['PERCENT'] ?>%"></div></div>
                                <span class="belveb-surveys__percent"><?= (int) $answer['PERCENT'] ?>%</span>
                                <span class="belveb-surveys__votes"><?= htmlspecialcharsbx($word((int) $answer['VOTES'], (string) GetMessage('BELVEB_SURVEYS_VOTE_1'), (string) GetMessage('BELVEB_SURVEYS_VOTE_2'), (string) GetMessage('BELVEB_SURVEYS_VOTE_5'))) ?></span>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
                <?php if ((int) $question['TEXT_COUNT'] > 0) { ?>
                    <p class="belveb-surveys__count"><?= htmlspecialcharsbx($word((int) $question['TEXT_COUNT'], (string) GetMessage('BELVEB_SURVEYS_ANSWER_1'), (string) GetMessage('BELVEB_SURVEYS_ANSWER_2'), (string) GetMessage('BELVEB_SURVEYS_ANSWER_5'))) ?></p>
                    <?php if ($question['TEXTS'] !== []) { ?>
                        <ul class="belveb-surveys__quotes">
                            <?php foreach ($question['TEXTS'] as $text) { ?>
                                <li><blockquote class="belveb-surveys__quote"><?= htmlspecialcharsbx((string) $text) ?></blockquote></li>
                            <?php } ?>
                        </ul>
                    <?php } ?>
                <?php } ?>
            </section>
        <?php } ?>
    </div>
</div>
