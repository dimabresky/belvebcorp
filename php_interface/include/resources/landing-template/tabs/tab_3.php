<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */
?>
<div class="flex flex-col gap-10">
    <?php
    $APPLICATION->IncludeComponent(
	"belveb:landing", 
	"files.list", 
	[
		"ITEMS" => "eyJkYXRhIjp7ImRhdGEiOnsiZmlsZXMiOlt7ImZpbGUiOiIvbG9jYWwvdG9vbHMvY2hhcml0eS1zYW1wbGVzL2xlYWZsZXQucGRmIiwibmFtZSI6ItCj0YHQu9C+0LLQuNGPINGB0L7RhtC40LDQu9GM0L3Qvi3RgdC/0L7RgNGC0LjQstC90L7Qs9C+INC80LDRgNCw0YTQvtC90LAgwqvQrdCy0LXRgNC10YHRgiA0LjDCuyJ9LHsiZmlsZSI6Ii9sb2NhbC90b29scy9jaGFyaXR5LXNhbXBsZXMvbGVhZmxldC5wZGYiLCJuYW1lIjoi0KPRgdC70L7QstC40Y8g0YHQvtGG0LjQsNC70YzQvdC+LdGB0L/QvtGA0YLQuNCy0L3QvtCz0L4g0LzQsNGA0LDRhNC+0L3QsCDCq9Ct0LLQtdGA0LXRgdGCIDUuMMK7In1dfX19",
		"COMPONENT_TEMPLATE" => "files.list"
	],
	false
);
    ?>
</div>
