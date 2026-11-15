<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$SNIPPETS = [
    'job-instruction.snp' => [
        'title' => 'Должностная инструкция — шаблон',
        'description' => 'Полный текст инструкции: разделы, подразделы и списки. Вставьте и замените плейсхолдеры.',
    ],
    'job-instruction-section.snp' => [
        'title' => 'Должностная инструкция — раздел',
        'description' => 'Заголовок раздела (1., 2., 3.) и маркированный список. Добавляйте в уже вставленный шаблон.',
    ],
    'job-instruction-subsection.snp' => [
        'title' => 'Должностная инструкция — подраздел',
        'description' => 'Подзаголовок (2.1., 2.2., …) и маркированный список.',
    ],
];
