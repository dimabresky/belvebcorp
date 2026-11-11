<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Doc\LibraryService;

class DocFavoritesComponent extends CBitrixComponent
{
    public function executeComponent(): void
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return;
        }

        $screen = LibraryService::screen((int) $USER->GetID());
        $folder = 0;
        $raw = $this->request['folder'] ?? null;
        if (is_scalar($raw) && preg_match('/^[1-9][0-9]{0,9}$/', (string) $raw) === 1) {
            $candidate = (int) $raw;
            foreach ($screen['folders'] as $item) {
                if ($item['id'] === $candidate) {
                    $folder = $candidate;
                    break;
                }
            }
        }

        $this->arResult = [
            'FOLDERS' => $screen['folders'],
            'FILES' => $screen['files'],
            'FOLDER' => $folder,
            'ERROR' => $screen['error'],
            'MAX_BYTES' => LibraryService::MAX_BYTES,
        ];
        $this->includeComponentTemplate();
    }
}
