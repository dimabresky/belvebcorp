<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arTemplateParameters = \Belveb\Landing\Parameters::template(
    (new \Belveb\Landing\FieldBuilder())
        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
        ->setCode('data')
        ->setName(GetMessage('BELVEB_LANDING_FOCUS_NAME'))
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::TEXTAREA)
                ->setCode('title')
                ->setName(GetMessage('BELVEB_LANDING_FOCUS_TITLE'))
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::TEXTAREA)
                ->setCode('text')
                ->setName(GetMessage('BELVEB_LANDING_FOCUS_TEXT'))
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                ->setCode('items')
                ->setName(GetMessage('BELVEB_LANDING_FOCUS_ITEMS'))
                ->setMultiple()
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('name')
                        ->setName(GetMessage('BELVEB_LANDING_FOCUS_ITEM_NAME'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::BOOLEAN)
                        ->setCode('done')
                        ->setName(GetMessage('BELVEB_LANDING_FOCUS_ITEM_DONE'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('heading')
                        ->setName(GetMessage('BELVEB_LANDING_FOCUS_ITEM_HEADING'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('caption')
                        ->setName(GetMessage('BELVEB_LANDING_FOCUS_ITEM_CAPTION'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('emoji')
                        ->setName(GetMessage('BELVEB_LANDING_FOCUS_ITEM_EMOJI'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('topic')
                        ->setName(GetMessage('BELVEB_LANDING_FOCUS_ITEM_TOPIC'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::HTML)
                        ->setCode('body')
                        ->setName(GetMessage('BELVEB_LANDING_FOCUS_ITEM_BODY'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                        ->setCode('extra')
                        ->setName(GetMessage('BELVEB_LANDING_FOCUS_EXTRA'))
                        ->setMultiple()
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                ->setCode('emoji')
                                ->setName(GetMessage('BELVEB_LANDING_FOCUS_EXTRA_EMOJI'))
                        )
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                ->setCode('name')
                                ->setName(GetMessage('BELVEB_LANDING_FOCUS_EXTRA_NAME'))
                        )
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::HTML)
                                ->setCode('text')
                                ->setName(GetMessage('BELVEB_LANDING_FOCUS_EXTRA_TEXT'))
                        )
                )
        )
        ->makeSettings()
);
