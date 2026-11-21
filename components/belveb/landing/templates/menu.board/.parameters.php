<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arTemplateParameters = \Belveb\Landing\Parameters::template(
    (new \Belveb\Landing\FieldBuilder())
        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
        ->setCode('data')
        ->setName(GetMessage('BELVEB_LANDING_MENU_NAME'))
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                ->setCode('title')
                ->setName(GetMessage('BELVEB_LANDING_MENU_TITLE'))
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                ->setCode('tabs')
                ->setName(GetMessage('BELVEB_LANDING_MENU_TABS'))
                ->setMultiple()
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('name')
                        ->setName(GetMessage('BELVEB_LANDING_MENU_TAB_NAME'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                        ->setCode('meals')
                        ->setName(GetMessage('BELVEB_LANDING_MENU_MEALS'))
                        ->setMultiple()
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                ->setCode('name')
                                ->setName(GetMessage('BELVEB_LANDING_MENU_MEAL_NAME'))
                        )
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                ->setCode('time')
                                ->setName(GetMessage('BELVEB_LANDING_MENU_MEAL_TIME'))
                        )
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                ->setCode('heading')
                                ->setName(GetMessage('BELVEB_LANDING_MENU_MEAL_HEADING'))
                        )
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                                ->setCode('dishes')
                                ->setName(GetMessage('BELVEB_LANDING_MENU_DISHES'))
                                ->setMultiple()
                                ->addChild(
                                    (new \Belveb\Landing\FieldBuilder())
                                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                        ->setCode('name')
                                        ->setName(GetMessage('BELVEB_LANDING_MENU_DISH_NAME'))
                                )
                                ->addChild(
                                    (new \Belveb\Landing\FieldBuilder())
                                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                        ->setTypeValue(\Belveb\Landing\FieldBuilder::TEXTAREA)
                                        ->setCode('text')
                                        ->setName(GetMessage('BELVEB_LANDING_MENU_DISH_TEXT'))
                                )
                        )
                )
        )
        ->makeSettings()
);
