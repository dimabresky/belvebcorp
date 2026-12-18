<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arTemplateParameters = \Belveb\Landing\Parameters::template(
    (new \Belveb\Landing\FieldBuilder())
        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
        ->setCode('data')
        ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_NAME'))
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                ->setCode('label')
                ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_LABEL'))
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::TEXTAREA)
                ->setCode('title')
                ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_TITLE'))
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::TEXTAREA)
                ->setCode('subtitle')
                ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_SUBTITLE'))
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::BOOLEAN)
                ->setCode('plain')
                ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_PLAIN'))
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                ->setCode('items')
                ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_ITEMS'))
                ->setMultiple()
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('name')
                        ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_ITEM_NAME'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('text')
                        ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_ITEM_TEXT'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::FILE)
                        ->setCode('icon')
                        ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_ITEM_ICON'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::FILE)
                        ->setCode('image')
                        ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_ITEM_IMAGE'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::HTML)
                        ->setCode('slide')
                        ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_ITEM_SLIDE'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('button')
                        ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_ITEM_BUTTON'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('button_variant')
                        ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_ITEM_VARIANT'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('link')
                        ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_ITEM_LINK'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::BOOLEAN)
                        ->setCode('new_tab')
                        ->setName(GetMessage('BELVEB_LANDING_DIRECTIONS_ITEM_NEW_TAB'))
                )
        )
        ->makeSettings()
);
