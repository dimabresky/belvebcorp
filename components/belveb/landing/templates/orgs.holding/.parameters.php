<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arTemplateParameters = \Belveb\Landing\Parameters::template(
    (new \Belveb\Landing\FieldBuilder())
        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
        ->setCode('data')
        ->setName(GetMessage('BELVEB_LANDING_HOLDING_NAME'))
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                ->setCode('items')
                ->setName(GetMessage('BELVEB_LANDING_HOLDING_ITEMS'))
                ->setMultiple()
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('name')
                        ->setName(GetMessage('BELVEB_LANDING_HOLDING_ITEM_NAME'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('activity')
                        ->setName(GetMessage('BELVEB_LANDING_HOLDING_ITEM_ACTIVITY'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::TEXTAREA)
                        ->setCode('goals')
                        ->setName(GetMessage('BELVEB_LANDING_HOLDING_ITEM_GOALS'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('director')
                        ->setName(GetMessage('BELVEB_LANDING_HOLDING_ITEM_DIRECTOR'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('email')
                        ->setName(GetMessage('BELVEB_LANDING_HOLDING_ITEM_EMAIL'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('site')
                        ->setName(GetMessage('BELVEB_LANDING_HOLDING_ITEM_SITE'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                        ->setCode('phones')
                        ->setName(GetMessage('BELVEB_LANDING_HOLDING_ITEM_PHONES'))
                        ->setMultiple()
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                ->setCode('label')
                                ->setName(GetMessage('BELVEB_LANDING_HOLDING_ITEM_PHONE_LABEL'))
                        )
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                ->setCode('number')
                                ->setName(GetMessage('BELVEB_LANDING_HOLDING_ITEM_PHONE_NUMBER'))
                        )
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::TEXTAREA)
                        ->setCode('address')
                        ->setName(GetMessage('BELVEB_LANDING_HOLDING_ITEM_ADDRESS'))
                )
        )
        ->makeSettings()
);
