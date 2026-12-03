<?php

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';

$APPLICATION->SetTitle('Работники');

$APPLICATION->IncludeComponent('belveb:employers.directory', '', [], false);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
