<?php

AddEventHandler('main', 'OnProlog', ['Belveb\\AjaxAccessEvents', 'onProlog']);
AddEventHandler('main', 'OnAfterUserAdd', ['Belveb\\UserEvents', 'onAfterUserAdd']);
AddEventHandler('iblock', 'OnIBlockPropertyBuildList', ['Belveb\\Media\\GalleryPropertyType', 'getUserTypeDescription']);
AddEventHandler('iblock', 'OnIBlockPropertyBuildList', ['Belveb\\Media\\CounterPropertyType', 'getUserTypeDescription']);
AddEventHandler('iblock', 'OnBeforeIBlockElementDelete', ['Belveb\\Media\\MediaEvents', 'onBeforeIBlockElementDelete']);
AddEventHandler('iblock', 'OnAfterIBlockElementDelete', ['Belveb\\Media\\MediaEvents', 'onAfterIBlockElementDelete']);
AddEventHandler('iblock', 'OnAfterIBlockElementUpdate', ['Belveb\\Media\\MediaEvents', 'onAfterIBlockElementUpdate']);
AddEventHandler('iblock', 'OnAfterIBlockElementAdd', ['Belveb\\Media\\MediaEvents', 'onAfterIBlockElementAdd']);
