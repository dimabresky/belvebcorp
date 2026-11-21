<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Media\Card;
use Belveb\Media\Catalog;
use Belveb\Media\NotFound;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class MediaComponent extends CBitrixComponent
{
    private const TEMPLATES = [
        'list' => '',
        'folder' => '#SECTION_CODE#/',
        'album' => 'album/#ELEMENT_CODE#/',
    ];

    /**
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        $folder = trim((string) ($arParams['SEF_FOLDER'] ?? ''));
        $arParams['SEF_FOLDER'] = $folder !== '' ? '/' . trim($folder, '/') . '/' : Card::BASE_URL;

        return $arParams;
    }

    public function executeComponent(): void
    {
        global $APPLICATION;

        $variables = [];
        $folderUrl = (string) $this->arParams['SEF_FOLDER'];
        // The folder root is a physical index.php: the core gives it as /folder/index.php, not as /folder/.
        $requested = (string) $this->request->getRequestedPage();
        if (rtrim($requested, '/') === $folderUrl . 'index.php') {
            $requested = $folderUrl;
        }
        $engine = new CComponentEngine($this);
        $page = $engine->guessComponentPath($folderUrl, self::TEMPLATES, $variables, $requested);

        $root = (string) Loc::getMessage('BELVEB_MEDIA_TITLE');
        $folder = null;
        $album = null;
        if ($page === 'list') {
            $title = $root;
        } elseif ($page === 'folder') {
            $folder = Catalog::folder((string) ($variables['SECTION_CODE'] ?? ''));
            $title = $folder === null ? '' : (string) Loc::getMessage('BELVEB_MEDIA_TITLE_SUFFIX', ['#NAME#' => $folder['name']]);
        } elseif ($page === 'album') {
            $album = Catalog::album((string) ($variables['ELEMENT_CODE'] ?? ''));
            $title = $album === null ? '' : (string) Loc::getMessage('BELVEB_MEDIA_TITLE_SUFFIX', ['#NAME#' => $album['name']]);
            $folder = $album !== null ? Catalog::folder((string) $album['folderCode']) : null;
        } else {
            $title = '';
        }

        if ($title === '') {
            NotFound::show((string) Loc::getMessage('BELVEB_MEDIA_NOT_FOUND'));

            return;
        }

        // The «Медиатека» crumb is already given by the site structure; H1 stays the section title.
        $APPLICATION->SetPageProperty('title', $title);
        if ($folder !== null) {
            $APPLICATION->AddChainItem((string) $folder['name'], $album !== null ? Card::url(true, (string) $folder['code']) : '');
        }
        if ($album !== null) {
            $APPLICATION->AddChainItem((string) $album['name']);
        }

        $this->arResult = [
            'FOLDER_CODE' => $folder !== null && $album === null ? (string) $folder['code'] : '',
            'ALBUM_CODE' => $album !== null ? (string) $album['code'] : '',
            'FOLDER_URL' => $folder !== null ? Card::url(true, (string) $folder['code']) : (string) $this->arParams['SEF_FOLDER'],
        ];
        $this->includeComponentTemplate($page);
    }
}
