<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arTemplateParameters = \Belveb\Landing\Parameters::template(
    (new \Belveb\Landing\FieldBuilder())
        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
        ->setCode('data')
        ->setName(GetMessage('BELVEB_LANDING_TIME_NAME'))
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                ->setCode('title')
                ->setName(GetMessage('BELVEB_LANDING_TIME_TITLE'))
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                ->setCode('head_time')
                ->setName(GetMessage('BELVEB_LANDING_TIME_HEAD_TIME'))
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                ->setCode('head_theme')
                ->setName(GetMessage('BELVEB_LANDING_TIME_HEAD_THEME'))
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                ->setCode('tabs')
                ->setName(GetMessage('BELVEB_LANDING_TIME_TABS'))
                ->setMultiple()
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('name')
                        ->setName(GetMessage('BELVEB_LANDING_TIME_TAB_NAME'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                        ->setCode('rows')
                        ->setName(GetMessage('BELVEB_LANDING_TIME_ROWS'))
                        ->setMultiple()
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                ->setCode('number')
                                ->setName(GetMessage('BELVEB_LANDING_TIME_NUMBER'))
                        )
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                ->setCode('dates')
                                ->setName(GetMessage('BELVEB_LANDING_TIME_DATES'))
                        )
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::TEXTAREA)
                                ->setCode('theme')
                                ->setName(GetMessage('BELVEB_LANDING_TIME_THEME'))
                        )
                )
        )
        ->makeSettings()
);
