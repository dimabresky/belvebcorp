<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arTemplateParameters = \Belveb\Landing\Parameters::template(
    (new \Belveb\Landing\FieldBuilder())
        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
        ->setCode('data')
        ->setName(GetMessage('BELVEB_LANDING_CONTACTS_NAME'))
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                ->setTypeValue(\Belveb\Landing\FieldBuilder::TEXTAREA)
                ->setCode('text')
                ->setName(GetMessage('BELVEB_LANDING_CONTACTS_LEAD'))
        )
        ->addChild(
            (new \Belveb\Landing\FieldBuilder())
                ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                ->setCode('groups')
                ->setName(GetMessage('BELVEB_LANDING_CONTACTS_GROUPS'))
                ->setMultiple()
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('title')
                        ->setName(GetMessage('BELVEB_LANDING_CONTACTS_TITLE'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                        ->setCode('title_color')
                        ->setName(GetMessage('BELVEB_LANDING_CONTACTS_TITLE_COLOR'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::BOOLEAN)
                        ->setCode('inline')
                        ->setName(GetMessage('BELVEB_LANDING_CONTACTS_INLINE'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                        ->setTypeValue(\Belveb\Landing\FieldBuilder::FILE)
                        ->setCode('image')
                        ->setName(GetMessage('BELVEB_LANDING_CONTACTS_IMAGE'))
                )
                ->addChild(
                    (new \Belveb\Landing\FieldBuilder())
                        ->setType(\Belveb\Landing\FieldBuilder::OBJECT)
                        ->setCode('items')
                        ->setName(GetMessage('BELVEB_LANDING_CONTACTS_ITEMS'))
                        ->setMultiple()
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                ->setCode('text')
                                ->setName(GetMessage('BELVEB_LANDING_CONTACTS_TEXT'))
                        )
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                ->setCode('text_color')
                                ->setName(GetMessage('BELVEB_LANDING_CONTACTS_TEXT_COLOR'))
                        )
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::FILE)
                                ->setCode('icon')
                                ->setName(GetMessage('BELVEB_LANDING_CONTACTS_ICON'))
                        )
                        ->addChild(
                            (new \Belveb\Landing\FieldBuilder())
                                ->setType(\Belveb\Landing\FieldBuilder::SIMPLE)
                                ->setTypeValue(\Belveb\Landing\FieldBuilder::STRING)
                                ->setCode('link')
                                ->setName(GetMessage('BELVEB_LANDING_CONTACTS_LINK'))
                        )
                )
        )
        ->makeSettings()
);
