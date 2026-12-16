<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arTemplateParameters = \Belveb\Landing\Parameters::template(
    (new \Belveb\Landing\FieldBuilder())
        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
        ->setCode('data')
        ->setName('Позиционирование')
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                ->setCode('title')
                ->setName('Заголовок')
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                ->setCode('subtitle')
                ->setName('Подзаголовок')
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::TEXTAREA)
                ->setCode('text')
                ->setName('Текст')
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                ->setCode('items')
                ->setName('Тезисы')
                ->setMultiple()
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('name')
                        ->setName('Текст')
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('bg')
                        ->setName('Фон (цвет или linear-gradient(...))')
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('name_color')
                        ->setName('Цвет текста')
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('sort')
                        ->setName('Сортировка')
                )
        )
        ->makeSettings()
);
