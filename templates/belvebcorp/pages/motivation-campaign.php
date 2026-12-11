<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

$APPLICATION->AddChainItem('Ресурсы', '/resources/');
$APPLICATION->AddChainItem('Мотивационная кампания');
?>
<div class="flex w-full flex-col gap-6">
    <div>
        <h1 class="break-words text-[28px] font-bold leading-8 text-foreground xl:text-[35px] xl:leading-[22.5px]"><?php $APPLICATION->ShowTitle(false); ?></h1>
        <?php
        echo $APPLICATION->GetNavChain(
            '/',
            0,
            SITE_TEMPLATE_PATH . '/components/bitrix/breadcrumb/.default/template.php',
            true,
            false
        );
        ?>
    </div>
    <?php
    $APPLICATION->IncludeComponent(
	"belveb:motivation.campaign", 
	".default", 
	[
		"CRM_REST" => "",
		"CRM_ENTITY_TYPE_ID" => "1144",
		"LOG" => "Y",
		"CONDITIONS" => "/local/components/belveb/motivation.campaign/files/usloviya-kampanii.pdf",
		"SHOW" => [
			0 => "employee_name",
			1 => "employee_number",
			2 => "employee_department",
			3 => "employee_position",
			4 => "client_unp",
			5 => "client_city",
			6 => "client_segment",
			7 => "contact_person",
			8 => "contact_phone",
			9 => "product",
			10 => "office",
			11 => "manager_name",
		],
		"REQUIRED" => [
			0 => "employee_name",
			1 => "employee_number",
			2 => "employee_department",
			3 => "employee_position",
			4 => "client_unp",
			5 => "client_city",
			6 => "client_segment",
			7 => "contact_person",
			8 => "contact_phone",
			9 => "product",
			10 => "office",
		],
		"COMPONENT_TEMPLATE" => ".default",
		"CRM_SYNC" => ""
	],
	false
);
    ?>
</div>
