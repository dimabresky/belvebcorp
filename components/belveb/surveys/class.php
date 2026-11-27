<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Surveys\Catalog;

class BelvebSurveysComponent extends CBitrixComponent
{
    public function onPrepareComponentParams($params): array
    {
        $page = (string) ($params['PAGE'] ?? 'list');
        if ($page !== 'form' && $page !== 'result') {
            $page = 'list';
        }
        $tab = (string) ($params['TAB'] ?? 'active');
        $params['PAGE'] = $page;
        $params['TAB'] = $tab === 'done' ? 'done' : 'active';
        $params['VOTE_ID'] = (int) ($params['VOTE_ID'] ?? 0);
        $params['LIST_PAGE'] = max(1, (int) ($params['LIST_PAGE'] ?? 1));
        $params['SAVED'] = (string) ($params['SAVED'] ?? 'N') === 'Y' ? 'Y' : 'N';

        return $params;
    }

    public function executeComponent(): void
    {
        global $APPLICATION, $USER;

        if (!$USER->IsAuthorized()) {
            $APPLICATION->AuthForm(GetMessage('BELVEB_SURVEYS_AUTH'));
            return;
        }

        $post = null;
        if (($this->request->getRequestMethod() ?? '') === 'POST' && $this->request->getPost('survey_action') !== null) {
            $post = $this->request->getPostList()->toArray();
            if (!check_bitrix_sessid()) {
                $post = ['invalid_sessid' => true];
            }
        }

        $result = (new Catalog())->view(
            (int) $USER->GetID(),
            (string) $this->arParams['PAGE'],
            (int) $this->arParams['VOTE_ID'],
            (int) $this->arParams['LIST_PAGE'],
            (string) $this->arParams['TAB'],
            $post,
            (string) $this->arParams['SAVED'] === 'Y' && $post === null
        );

        $sendAjax = ($this->request->getRequestMethod() ?? '') === 'POST'
            && (string) $this->request->getPost('surveys_ajax') === 'send'
            && (string) $this->arParams['PAGE'] === 'form';
        if ($sendAjax) {
            $APPLICATION->RestartBuffer();
            header('Content-Type: application/json; charset=UTF-8');
            if (($result['MODE'] ?? '') === 'sent') {
                echo '{"ok":true}';
                die();
            }
            if (!empty($result['REDIRECT'])) {
                echo json_encode([
                    'ok' => false,
                    'redirect' => (string) $result['REDIRECT'],
                ], JSON_UNESCAPED_UNICODE);
                die();
            }
            $questions = [];
            foreach ((array) ($result['QUESTIONS'] ?? []) as $question) {
                if ((string) ($question['ERROR'] ?? '') === 'required') {
                    $questions[] = (int) $question['ID'];
                }
            }
            $code = (string) ($result['ERROR'] ?? '');
            $message = '';
            if ($code === 'empty') {
                $message = (string) GetMessage('BELVEB_SURVEYS_EMPTY_FORM');
            } elseif ($code === 'failed') {
                $message = (string) GetMessage('BELVEB_SURVEYS_FAILED');
            } elseif ($questions !== []) {
                $message = (string) GetMessage('BELVEB_SURVEYS_REQUIRED');
            }
            echo json_encode([
                'ok' => false,
                'error' => $message,
                'questions' => $questions,
            ], JSON_UNESCAPED_UNICODE);
            die();
        }

        if (!empty($result['REDIRECT'])) {
            LocalRedirect((string) $result['REDIRECT']);
        }
        if (($result['MODE'] ?? '') === 'missing') {
            \CHTTP::SetStatus('404 Not Found');
        }

        $ajax = (string) $this->request->get('surveys_ajax') === 'Y'
            && (string) $this->arParams['PAGE'] === 'list';
        if ($ajax) {
            $APPLICATION->RestartBuffer();
        }

        $this->arResult = $result;
        $this->includeComponentTemplate();

        if ($ajax) {
            die();
        }
    }
}
