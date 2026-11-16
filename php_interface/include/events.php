<?php

AddEventHandler('main', 'OnProlog', ['Belveb\\AjaxAccessEvents', 'onProlog']);
AddEventHandler('main', 'OnAfterUserAdd', ['Belveb\\UserEvents', 'onAfterUserAdd']);
AddEventHandler('', 'BelvebProfileCoverThemeOnAfterAdd', ['Belveb\\Profile\\CoverThemes', 'clearCache']);
AddEventHandler('', 'BelvebProfileCoverThemeOnAfterUpdate', ['Belveb\\Profile\\CoverThemes', 'clearCache']);
AddEventHandler('', 'BelvebProfileCoverThemeOnAfterDelete', ['Belveb\\Profile\\CoverThemes', 'clearCache']);
