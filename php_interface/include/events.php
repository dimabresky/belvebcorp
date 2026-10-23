<?php

require_once __DIR__ . '/classes/AjaxAccessEvents.php';

AddEventHandler('main', 'OnProlog', ['Belveb\\AjaxAccessEvents', 'onProlog']);
