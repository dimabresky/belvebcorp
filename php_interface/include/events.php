<?php

AddEventHandler('main', 'OnProlog', ['Belveb\\AjaxAccessEvents', 'onProlog']);
AddEventHandler('', 'BelvebProfileCoverThemeOnAfterAdd', ['Belveb\\Profile\\CoverThemes', 'clearCache']);
AddEventHandler('', 'BelvebProfileCoverThemeOnAfterUpdate', ['Belveb\\Profile\\CoverThemes', 'clearCache']);
AddEventHandler('', 'BelvebProfileCoverThemeOnAfterDelete', ['Belveb\\Profile\\CoverThemes', 'clearCache']);
