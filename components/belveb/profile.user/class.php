<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Media\NotFound;
use Belveb\People\Employees;
use Belveb\User\ProfilePage;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UserTable;

Loc::loadMessages(__FILE__);

class ProfileUserComponent extends CBitrixComponent
{
  /** SEF template: /profile/{USER_ID}/ */
    private const TEMPLATE = '#USER_ID#/';

    /**
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        $folder = trim((string) ($arParams['SEF_FOLDER'] ?? ''));
        $arParams['SEF_FOLDER'] = $folder !== '' ? '/' . trim($folder, '/') . '/' : '/profile/';

        return $arParams;
    }

    public function executeComponent(): void
    {
        global $APPLICATION, $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            NotFound::show((string) Loc::getMessage('BELVEB_PROFILE_USER_NOT_FOUND'));

            return;
        }

        $viewerId = (int) $USER->GetID();
        $subjectId = $this->resolveSubjectId();
        if ($subjectId < 1) {
            NotFound::show((string) Loc::getMessage('BELVEB_PROFILE_USER_NOT_FOUND'));

            return;
        }

        if ($subjectId === $viewerId) {
            LocalRedirect(ProfilePage::OWN_URL);
        }

        if (!$this->isVisibleEmployee($subjectId)) {
            NotFound::show((string) Loc::getMessage('BELVEB_PROFILE_USER_NOT_FOUND'));

            return;
        }

        $APPLICATION->SetTitle($this->pageTitle($subjectId));
        ProfilePage::markColleagueView($APPLICATION);

        $this->arResult = [
            'SUBJECT_USER_ID' => $subjectId,
        ];
        $this->includeComponentTemplate();
    }

    private function resolveSubjectId(): int
    {
        $fromParams = ProfilePage::parseUserId($this->arParams['USER_ID'] ?? 0);
        if ($fromParams > 0) {
            return $fromParams;
        }

        $variables = [];
        $folderUrl = (string) $this->arParams['SEF_FOLDER'];
        $requested = (string) $this->request->getRequestedPage();
        if (rtrim($requested, '/') === $folderUrl . 'index.php') {
            $requested = $folderUrl;
        }
        $engine = new CComponentEngine($this);
        $page = $engine->guessComponentPath($folderUrl, ['user' => self::TEMPLATE], $variables, $requested);
        if ($page === 'user') {
            return ProfilePage::parseUserId($variables['USER_ID'] ?? 0);
        }

        return ProfilePage::parseUserId($this->request->get('USER_ID'));
    }

    private function isVisibleEmployee(int $userId): bool
    {
        $filter = Employees::baseFilter();
        $filter['=ID'] = $userId;

        $row = UserTable::getList([
            'filter' => $filter,
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }

    private function pageTitle(int $userId): string
    {
        $row = UserTable::getList([
            'filter' => ['=ID' => $userId, '=ACTIVE' => 'Y'],
            'select' => ['ID', 'NAME', 'LAST_NAME', 'SECOND_NAME'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($row)) {
            return '';
        }
        $parts = [];
        foreach (['LAST_NAME', 'NAME', 'SECOND_NAME'] as $key) {
            $part = trim((string) ($row[$key] ?? ''));
            if ($part !== '') {
                $parts[] = $part;
            }
        }

        return implode(' ', $parts);
    }
}