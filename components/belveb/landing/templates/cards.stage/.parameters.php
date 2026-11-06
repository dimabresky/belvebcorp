<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arTemplateParameters = \Belveb\Landing\Parameters::template(
    (new \Belveb\Landing\FieldBuilder())
        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
        ->setCode('data')
        ->setName(GetMessage('BELVEB_LANDING_CARDS_STAGE_NAME'))
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                ->setCode('title')
                ->setName(GetMessage('BELVEB_LANDING_CARDS_STAGE_TITLE'))
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                ->setCode('items')
                ->setName(GetMessage('BELVEB_LANDING_CARDS_STAGE_ITEMS'))
                ->setMultiple()
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('title')
                        ->setName(GetMessage('BELVEB_LANDING_CARDS_STAGE_ITEM_TITLE'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::TEXTAREA)
                        ->setCode('text')
                        ->setName(GetMessage('BELVEB_LANDING_CARDS_STAGE_ITEM_TEXT'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('label')
                        ->setName(GetMessage('BELVEB_LANDING_CARDS_STAGE_ITEM_LABEL'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::FILE)
                        ->setCode('image')
                        ->setName(GetMessage('BELVEB_LANDING_CARDS_STAGE_ITEM_IMAGE'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('link')
                        ->setName(GetMessage('BELVEB_LANDING_CARDS_STAGE_ITEM_LINK'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::BOOLEAN)
                        ->setCode('new_tab')
                        ->setName(GetMessage('BELVEB_LANDING_CARDS_STAGE_ITEM_NEW_TAB'))
                )
        )
        ->makeSettings()
);
