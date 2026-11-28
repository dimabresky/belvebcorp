<?php

namespace Belveb\Surveys;

use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;
use Bitrix\Vote\AnswerTable;
use Bitrix\Vote\AnswerTypes;
use Bitrix\Vote\ChannelTable;
use Bitrix\Vote\EventQuestionTable;
use Bitrix\Vote\EventTable;
use Bitrix\Vote\QuestionTable;
use Bitrix\Vote\QuestionTypes;
use Bitrix\Vote\VoteTable;
use RuntimeException;

/**
 * Channel belveb_surveys, the demo vote, and the data the surveys component renders.
 * A second install does not create another channel or another demo vote.
 */
final class Catalog
{
    public const CHANNEL = 'BELVEB_SURVEYS';

    public const DEMO_EVENT = 'belveb_survey_demo';

    public const PAGE_SIZE = 6;

    private const DRAFT = 'belveb.surveys';

    private const TEXT_LIMIT = 4000;

    private const TEXT_PREVIEW = 200;

    private const DEMO_VOTERS = 4;

    /**
     * @return array{created: list<string>}
     */
    public function install(): array
    {
        if (!Loader::includeModule('vote')) {
            throw new RuntimeException('Модуль vote не установлен.');
        }

        $created = [];
        $this->deactivateDemoVoters();
        $channelId = $this->channelId();
        if ($channelId < 1) {
            $channelId = $this->addChannel();
            $created[] = 'channel';
        }

        $voteId = $this->voteIdByEvent($channelId, self::DEMO_EVENT);
        if ($voteId < 1) {
            $voteId = $this->addDemoVote($channelId);
            try {
                $this->addDemoQuestions($voteId);
            } catch (\Throwable $exception) {
                \CVote::Delete($voteId);
                throw $exception;
            }
            $created[] = 'vote';
        }

        foreach ($this->samples() as $index => $sample) {
            if ($this->voteIdByEvent($channelId, $sample['event']) > 0) {
                continue;
            }
            $voteId = $this->addSampleVote($channelId, $sample, $index + 1);
            try {
                $questionId = $this->addQuestion($voteId, 100, $sample['question'], QuestionTypes::RADIO, true);
                foreach ($sample['answers'] as $answerIndex => $answer) {
                    $this->addAnswer($questionId, ($answerIndex + 1) * 100, $answer, AnswerTypes::RADIO);
                }
            } catch (\Throwable $exception) {
                \CVote::Delete($voteId);
                throw $exception;
            }
            $created[] = $sample['event'];
        }

        foreach ($this->finishedSamples() as $sample) {
            if ($this->voteIdByEvent($channelId, $sample['event']) > 0) {
                continue;
            }
            $voteId = $this->addSampleVote($channelId, $sample, 30, true);
            try {
                $questions = $this->addSampleQuestions($voteId, $sample['questions']);
                if ($this->fillFinishedVote($voteId, $questions) < 1) {
                    $this->fail('Не удалось записать демонстрационные ответы.');
                }
                $this->closeVote($voteId);
            } catch (\Throwable $exception) {
                \CVote::Delete($voteId);
                throw $exception;
            }
            $created[] = $sample['event'];
        }

        return ['created' => $created];
    }

    public function title(int $voteId): string
    {
        $vote = $this->vote($voteId);
        if ($vote === null) {
            return '';
        }

        return (string) $vote['TITLE'];
    }

    /**
     * @param array<string, mixed>|null $post
     * @return array<string, mixed>
     */
    public function view(
        int $userId,
        string $page,
        int $voteId,
        int $listPage,
        string $tab,
        ?array $post,
        bool $saved
    ): array {
        if (!Loader::includeModule('vote')) {
            return ['MODE' => 'unavailable'];
        }

        if ($page === 'form' || $page === 'result') {
            return $this->voteView($userId, $page, $voteId, $post, $saved);
        }

        return $this->listView($userId, $listPage, $tab === 'done' ? 'done' : 'active');
    }

    public static function plural(int $count, string $one, string $few, string $many): string
    {
        $tail = abs($count) % 100;
        $last = $tail % 10;
        if ($tail > 10 && $tail < 20) {
            return $many;
        }
        if ($last > 1 && $last < 5) {
            return $few;
        }
        if ($last === 1) {
            return $one;
        }

        return $many;
    }

    /**
     * @return array<string, mixed>
     */
    private function listView(int $userId, int $listPage, string $tab): array
    {
        $channelId = $this->channelId();
        $now = new DateTime();
        $rows = [];
        if ($channelId > 0) {
            $found = VoteTable::getList([
                'filter' => [
                    '=CHANNEL_ID' => $channelId,
                    '=ACTIVE' => 'Y',
                ],
                'select' => ['ID', 'TITLE', 'DATE_START', 'DATE_END'],
                'order' => ['DATE_START' => 'DESC', 'ID' => 'DESC'],
            ]);
            while ($row = $found->fetch()) {
                $phase = $this->phase($row['DATE_START'], $row['DATE_END'], $now);
                if ($phase === 'upcoming') {
                    continue;
                }
                if (($tab === 'done') !== ($phase === 'finished')) {
                    continue;
                }
                $rows[] = $row;
            }
        }

        $count = count($rows);
        $pages = max(1, (int) ceil($count / self::PAGE_SIZE));
        $listPage = min(max(1, $listPage), $pages);
        $slice = array_slice($rows, ($listPage - 1) * self::PAGE_SIZE, self::PAGE_SIZE);
        $ids = [];
        foreach ($slice as $row) {
            $ids[] = (int) $row['ID'];
        }
        $voted = $this->votedIds($userId, $ids);
        $questions = $this->questionsOf($ids);
        $answers = $tab === 'done' ? $this->answerCounts($ids) : [];

        $items = [];
        foreach ($slice as $row) {
            $id = (int) $row['ID'];
            $finished = $tab === 'done';
            $passed = !$finished && isset($voted[$id]);
            $item = [
                'ID' => $id,
                'TITLE' => (string) $row['TITLE'],
                'DATES' => $this->span($row['DATE_START'], $row['DATE_END']),
                'STATUS' => $passed ? 'passed' : ($finished ? 'finished' : 'active'),
                'DRAFT' => !$finished && !$passed && $this->hasDraft($userId, $id),
                'URL' => $finished ? '/surveys/' . $id . '/result/' : '/surveys/' . $id . '/',
                'MINUTES' => 1,
                'QUESTIONS' => 0,
                'ANSWERS' => 0,
                'PERCENT' => 0,
            ];
            if ($finished) {
                $item['ANSWERS'] = $answers[$id] ?? 0;
                $item['PERCENT'] = $this->participation(
                    $id,
                    $item['ANSWERS'],
                    $row['DATE_START'],
                    $row['DATE_END']
                );
            } else {
                $pack = $questions[$id] ?? ['COUNT' => 0, 'CHARS' => 0];
                $item['QUESTIONS'] = $pack['COUNT'];
                $item['MINUTES'] = max(1, (int) ceil($pack['CHARS'] / 900));
            }
            $items[] = $item;
        }

        return [
            'MODE' => 'list',
            'TAB' => $tab,
            'PAGE' => $listPage,
            'PAGES' => $pages,
            'ITEMS' => $items,
        ];
    }

    /**
     * @param array<string, mixed>|null $post
     * @return array<string, mixed>
     */
    private function voteView(int $userId, string $page, int $voteId, ?array $post, bool $saved): array
    {
        $vote = $this->vote($voteId);
        if ($vote === null) {
            return ['MODE' => 'missing'];
        }

        $now = new DateTime();
        $phase = $this->phase($vote['DATE_START'], $vote['DATE_END'], $now);
        if ($phase === 'upcoming') {
            return ['MODE' => 'upcoming', 'TITLE' => (string) $vote['TITLE']];
        }
        if ($phase === 'finished' && $page === 'form') {
            return ['REDIRECT' => '/surveys/' . $voteId . '/result/'];
        }
        if ($phase === 'active' && $page === 'result') {
            return ['REDIRECT' => '/surveys/' . $voteId . '/'];
        }

        $questions = $this->formQuestions($voteId);
        $voted = isset($this->votedIds($userId, [$voteId])[$voteId]);
        if ($page === 'form' && $voted) {
            return ['REDIRECT' => '/surveys/'];
        }

        if ($page === 'result') {
            return $this->resultView($vote, $questions);
        }

        $values = $this->draft($userId, $voteId);
        $errors = [];
        $formError = '';
        $notice = $saved ? 'saved' : '';

        if ($post !== null) {
            if (!empty($post['invalid_sessid'])) {
                $formError = 'failed';
            } else {
                $values = $this->valuesFromRequest($questions, $post);
                $action = (string) ($post['survey_action'] ?? '');
                if ($action === 'save') {
                    $this->storeDraft($userId, $voteId, $values);

                    return ['REDIRECT' => '/surveys/' . $voteId . '/?saved=1'];
                }
                if ($action === 'send') {
                    $errors = $this->validate($questions, $values);
                    if ($errors === [] && !$this->filled($questions, $values)) {
                        $formError = 'empty';
                    }
                    if ($errors === [] && $formError === '') {
                        if ($this->send($voteId, $questions, $values)) {
                            $this->clearDraft($userId, $voteId);
                            if ((string) ($post['surveys_ajax'] ?? '') === 'send') {
                                return ['MODE' => 'sent'];
                            }

                            return ['REDIRECT' => '/surveys/'];
                        }
                        $formError = 'failed';
                    }
                    $notice = '';
                }
            }
        }

        return [
            'MODE' => 'form',
            'ID' => $voteId,
            'TITLE' => (string) $vote['TITLE'],
            'NOTICE' => $notice,
            'ERROR' => $formError,
            'QUESTIONS' => $this->presentQuestions($questions, $values, $errors),
        ];
    }

    /**
     * @param array<string, mixed> $vote
     * @param list<array<string, mixed>> $questions
     * @return array<string, mixed>
     */
    private function resultView(array $vote, array $questions): array
    {
        $voteId = (int) $vote['ID'];
        $answers = $this->answerCounts([$voteId]);
        $count = $answers[$voteId] ?? 0;
        $textIds = [];
        foreach ($questions as $question) {
            foreach ($question['TEXT_FIELDS'] as $field) {
                $textIds[$field['ID']] = $question['ID'];
            }
        }
        $texts = $this->texts($textIds);

        $presented = [];
        foreach ($questions as $question) {
            $quotes = $texts[$question['ID']] ?? ['COUNT' => 0, 'ITEMS' => []];
            $row = [
                'ID' => $question['ID'],
                'TEXT' => $question['TEXT'],
                'REQUIRED' => $question['REQUIRED'],
                'ANSWERS' => [],
                'TEXTS' => $quotes['ITEMS'],
                'TEXT_COUNT' => $quotes['COUNT'],
            ];
            $base = max(0, (int) $question['COUNTER']);
            foreach ($question['ANSWERS'] as $answer) {
                $votes = max(0, (int) $answer['COUNTER']);
                $percent = $base > 0 ? (int) round($votes * 100 / $base) : 0;
                $row['ANSWERS'][] = [
                    'TEXT' => $answer['TEXT'],
                    'VOTES' => $votes,
                    'PERCENT' => $percent,
                ];
            }
            $presented[] = $row;
        }

        return [
            'MODE' => 'result',
            'ID' => $voteId,
            'TITLE' => (string) $vote['TITLE'],
            'ANSWERS' => $count,
            'PERCENT' => $this->participation($voteId, $count, $vote['DATE_START'], $vote['DATE_END']),
            'QUESTIONS' => $presented,
        ];
    }

    /**
     * @param list<array<string, mixed>> $questions
     * @param array{radio: array<int, int>, check: array<int, list<int>>, text: array<int, string>} $values
     * @param array<int, string> $errors
     * @return list<array<string, mixed>>
     */
    private function presentQuestions(array $questions, array $values, array $errors): array
    {
        $presented = [];
        foreach ($questions as $question) {
            $id = $question['ID'];
            $answers = [];
            foreach ($question['ANSWERS'] as $answer) {
                $answerId = $answer['ID'];
                $checked = false;
                if ($question['TYPE'] === 'radio' || $question['TYPE'] === 'dropdown') {
                    $checked = (int) ($values['radio'][$id] ?? 0) === $answerId;
                } elseif ($question['TYPE'] === 'checkbox' || $question['TYPE'] === 'multiselect') {
                    $checked = in_array($answerId, $values['check'][$id] ?? [], true);
                }
                $answers[] = [
                    'ID' => $answerId,
                    'TEXT' => $answer['TEXT'],
                    'CHECKED' => $checked,
                ];
            }
            $fields = [];
            foreach ($question['TEXT_FIELDS'] as $field) {
                $fields[] = [
                    'ID' => $field['ID'],
                    'KIND' => $field['KIND'],
                    'TEXT' => $field['TEXT'],
                    'VALUE' => (string) ($values['text'][$field['ID']] ?? ''),
                ];
            }
            $presented[] = [
                'ID' => $id,
                'TEXT' => $question['TEXT'],
                'REQUIRED' => $question['REQUIRED'],
                'TYPE' => $question['TYPE'],
                'ERROR' => $errors[$id] ?? '',
                'ANSWERS' => $answers,
                'TEXT_FIELDS' => $fields,
            ];
        }

        return $presented;
    }

    /**
     * @param list<array<string, mixed>> $questions
     * @param array<string, mixed> $source
     * @return array{radio: array<int, int>, check: array<int, list<int>>, text: array<int, string>}
     */
    private function valuesFromRequest(array $questions, array $source): array
    {
        $values = ['radio' => [], 'check' => [], 'text' => []];
        foreach ($questions as $question) {
            $id = $question['ID'];
            if ($question['TYPE'] === 'radio' || $question['TYPE'] === 'dropdown') {
                $key = $question['TYPE'] === 'dropdown' ? 'vote_dropdown_' : 'vote_radio_';
                $answerId = (int) ($source[$key . $id] ?? 0);
                if (isset($question['MAP'][$answerId])) {
                    $values['radio'][$id] = $answerId;
                }
            } elseif ($question['TYPE'] === 'checkbox' || $question['TYPE'] === 'multiselect') {
                $key = $question['TYPE'] === 'multiselect' ? 'vote_multiselect_' : 'vote_checkbox_';
                $raw = $source[$key . $id] ?? [];
                if (!is_array($raw)) {
                    $raw = [$raw];
                }
                $picked = [];
                foreach ($raw as $answerId) {
                    $answerId = (int) $answerId;
                    if (isset($question['MAP'][$answerId])) {
                        $picked[] = $answerId;
                    }
                }
                $values['check'][$id] = $picked;
            }
            foreach ($question['TEXT_FIELDS'] as $field) {
                $values['text'][$field['ID']] = $this->readText($source, $field);
            }
        }

        return $values;
    }

    /**
     * @param list<array<string, mixed>> $questions
     * @param array{radio: array<int, int>, check: array<int, list<int>>, text: array<int, string>} $values
     * @return array<int, string>
     */
    private function validate(array $questions, array $values): array
    {
        $errors = [];
        foreach ($questions as $question) {
            if (!$question['REQUIRED']) {
                continue;
            }
            if (!$this->answered($question, $values)) {
                $errors[$question['ID']] = 'required';
            }
        }

        return $errors;
    }

    /**
     * @param list<array<string, mixed>> $questions
     * @param array{radio: array<int, int>, check: array<int, list<int>>, text: array<int, string>} $values
     */
    private function filled(array $questions, array $values): bool
    {
        foreach ($questions as $question) {
            if ($this->answered($question, $values)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $question
     * @param array{radio: array<int, int>, check: array<int, list<int>>, text: array<int, string>} $values
     */
    private function answered(array $question, array $values): bool
    {
        $id = $question['ID'];
        if ($question['TYPE'] === 'radio' || $question['TYPE'] === 'dropdown') {
            if ((int) ($values['radio'][$id] ?? 0) > 0) {
                return true;
            }
        } elseif ($question['TYPE'] === 'checkbox' || $question['TYPE'] === 'multiselect') {
            if (($values['check'][$id] ?? []) !== []) {
                return true;
            }
        }

        foreach ($question['TEXT_FIELDS'] as $field) {
            if (trim((string) ($values['text'][$field['ID']] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array<string, mixed>> $questions
     * @param array{radio: array<int, int>, check: array<int, list<int>>, text: array<int, string>} $values
     */
    private function send(int $voteId, array $questions, array $values): bool
    {
        $ballot = [];
        foreach ($questions as $question) {
            $id = $question['ID'];
            if ($question['TYPE'] === 'radio' || $question['TYPE'] === 'dropdown') {
                $answerId = (int) ($values['radio'][$id] ?? 0);
                if ($answerId > 0) {
                    $key = $question['TYPE'] === 'dropdown' ? 'vote_dropdown_' : 'vote_radio_';
                    $ballot[$key . $id] = $answerId;
                }
            } elseif ($question['TYPE'] === 'checkbox' || $question['TYPE'] === 'multiselect') {
                $picked = $values['check'][$id] ?? [];
                if ($picked !== []) {
                    $key = $question['TYPE'] === 'multiselect' ? 'vote_multiselect_' : 'vote_checkbox_';
                    $ballot[$key . $id] = $picked;
                }
            }
            foreach ($question['TEXT_FIELDS'] as $field) {
                $text = trim((string) ($values['text'][$field['ID']] ?? ''));
                if ($text === '') {
                    continue;
                }
                $key = $field['KIND'] === 'line' ? 'vote_field_' : 'vote_memo_';
                $ballot[$key . $field['ID']] = $text;
            }
        }

        try {
            return (new \Bitrix\Vote\Vote($voteId))->voteFor($ballot);
        } catch (\Throwable $exception) {
            return false;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function formQuestions(int $voteId): array
    {
        $data = \Bitrix\Vote\Vote::getData($voteId);
        if (!is_array($data) || !isset($data['QUESTIONS']) || !is_array($data['QUESTIONS'])) {
            return [];
        }

        $questions = [];
        foreach ($data['QUESTIONS'] as $question) {
            if (!$this->yes($question['ACTIVE'] ?? 'Y')) {
                continue;
            }
            $answers = [];
            $fields = [];
            $map = [];
            $rawAnswers = is_array($question['ANSWERS'] ?? null) ? $question['ANSWERS'] : [];
            foreach ($rawAnswers as $answer) {
                if (!$this->yes($answer['ACTIVE'] ?? 'Y')) {
                    continue;
                }
                $answerId = (int) $answer['ID'];
                $field = (int) ($answer['FIELD_TYPE'] ?? 0);
                $text = trim(strip_tags((string) ($answer['MESSAGE'] ?? '')));
                if ($field === AnswerTypes::TEXT || $field === AnswerTypes::TEXTAREA) {
                    $fields[] = [
                        'ID' => $answerId,
                        'KIND' => $field === AnswerTypes::TEXT ? 'line' : 'memo',
                        'TEXT' => $text,
                    ];
                    continue;
                }
                $answers[] = [
                    'ID' => $answerId,
                    'TEXT' => $text,
                    'COUNTER' => (int) ($answer['COUNTER'] ?? 0),
                    'FIELD' => $field,
                ];
                $map[$answerId] = true;
            }
            if ($answers === [] && $fields === []) {
                continue;
            }
            $questions[] = [
                'ID' => (int) $question['ID'],
                'TEXT' => trim(strip_tags((string) ($question['QUESTION'] ?? ''))),
                'REQUIRED' => $this->yes($question['REQUIRED'] ?? 'N'),
                'TYPE' => $this->kind((int) ($question['FIELD_TYPE'] ?? 0), $answers),
                'COUNTER' => (int) ($question['COUNTER'] ?? 0),
                'TEXT_FIELDS' => $fields,
                'ANSWERS' => $answers,
                'MAP' => $map,
            ];
        }

        return $questions;
    }

    /**
     * @param list<array{FIELD: int}> $answers
     */
    private function kind(int $field, array $answers): string
    {
        if ($answers === []) {
            return 'text';
        }
        if ($field === QuestionTypes::COMPATIBILITY) {
            $field = (int) $answers[0]['FIELD'];
        }
        if ($field === QuestionTypes::CHECKBOX || $field === AnswerTypes::CHECKBOX) {
            return 'checkbox';
        }
        if ($field === QuestionTypes::MULTISELECT || $field === AnswerTypes::MULTISELECT) {
            return 'multiselect';
        }
        if ($field === QuestionTypes::DROPDOWN || $field === AnswerTypes::DROPDOWN) {
            return 'dropdown';
        }

        return 'radio';
    }

    /**
     * @param array<string, mixed> $source
     * @param array{ID: int, KIND: string} $field
     */
    private function readText(array $source, array $field): string
    {
        $key = ($field['KIND'] === 'line' ? 'vote_field_' : 'vote_memo_') . $field['ID'];
        $text = trim((string) ($source[$key] ?? ''));
        if (mb_strlen($text) > self::TEXT_LIMIT) {
            $text = mb_substr($text, 0, self::TEXT_LIMIT);
        }

        return $text;
    }

    /**
     * @param list<int> $ids
     * @return array<int, array{COUNT: int, CHARS: int}>
     */
    private function questionsOf(array $ids): array
    {
        $pack = [];
        foreach ($ids as $id) {
            $pack[$id] = ['COUNT' => 0, 'CHARS' => 0];
        }
        if ($ids === []) {
            return $pack;
        }

        $questionIds = [];
        $voteOf = [];
        $rows = QuestionTable::getList([
            'filter' => ['@VOTE_ID' => $ids, '=ACTIVE' => 'Y'],
            'select' => ['ID', 'VOTE_ID', 'QUESTION'],
        ]);
        while ($row = $rows->fetch()) {
            $voteId = (int) $row['VOTE_ID'];
            $questionId = (int) $row['ID'];
            if (!isset($pack[$voteId])) {
                continue;
            }
            $pack[$voteId]['COUNT']++;
            $pack[$voteId]['CHARS'] += mb_strlen(trim(strip_tags((string) $row['QUESTION'])));
            $questionIds[] = $questionId;
            $voteOf[$questionId] = $voteId;
        }
        if ($questionIds === []) {
            return $pack;
        }

        $answers = AnswerTable::getList([
            'filter' => ['@QUESTION_ID' => $questionIds, '=ACTIVE' => 'Y'],
            'select' => ['QUESTION_ID', 'MESSAGE', 'FIELD_TYPE'],
        ]);
        while ($row = $answers->fetch()) {
            $field = (int) $row['FIELD_TYPE'];
            if ($field === AnswerTypes::TEXT || $field === AnswerTypes::TEXTAREA) {
                continue;
            }
            $questionId = (int) $row['QUESTION_ID'];
            $voteId = $voteOf[$questionId] ?? 0;
            if (!isset($pack[$voteId])) {
                continue;
            }
            $pack[$voteId]['CHARS'] += mb_strlen(trim(strip_tags((string) $row['MESSAGE'])));
        }

        return $pack;
    }

    /**
     * @param list<int> $ids
     * @return array<int, int>
     */
    private function answerCounts(array $ids): array
    {
        $counts = [];
        foreach ($ids as $id) {
            $counts[$id] = 0;
        }
        if ($ids === []) {
            return $counts;
        }

        $seen = [];
        $rows = EventTable::getList([
            'filter' => ['@VOTE_ID' => $ids, '=VALID' => 'Y'],
            'select' => ['VOTE_ID', 'UID' => 'USER.AUTH_USER_ID'],
        ]);
        while ($row = $rows->fetch()) {
            $voteId = (int) $row['VOTE_ID'];
            $userId = (int) $row['UID'];
            if ($userId < 1 || isset($seen[$voteId][$userId]) || !isset($counts[$voteId])) {
                continue;
            }
            $seen[$voteId][$userId] = true;
            $counts[$voteId]++;
        }

        return $counts;
    }

    /**
     * @param list<int> $ids
     * @return array<int, true>
     */
    private function votedIds(int $userId, array $ids): array
    {
        $voted = [];
        if ($userId < 1 || $ids === []) {
            return $voted;
        }

        $rows = EventTable::getList([
            'filter' => [
                '@VOTE_ID' => $ids,
                '=VALID' => 'Y',
                '=USER.AUTH_USER_ID' => $userId,
            ],
            'select' => ['VOTE_ID'],
        ]);
        while ($row = $rows->fetch()) {
            $voted[(int) $row['VOTE_ID']] = true;
        }

        return $voted;
    }

    private function participation(int $voteId, int $answers, $start, $end): int
    {
        if ($answers < 1) {
            return 0;
        }
        $eligible = [];
        $users = UserTable::getList([
            'filter' => [
                '=ACTIVE' => 'Y',
                '<=DATE_REGISTER' => $this->moment($end),
                '>=LAST_LOGIN' => $this->moment($start),
            ],
            'select' => ['ID'],
        ]);
        while ($row = $users->fetch()) {
            $eligible[(int) $row['ID']] = true;
        }
        $voters = [];
        $events = EventTable::getList([
            'filter' => ['=VOTE_ID' => $voteId, '=VALID' => 'Y'],
            'select' => ['UID' => 'USER.AUTH_USER_ID'],
        ]);
        while ($row = $events->fetch()) {
            $userId = (int) $row['UID'];
            if ($userId > 0) {
                $voters[$userId] = true;
            }
        }
        $base = count($eligible);
        foreach (array_keys($voters) as $userId) {
            if (!isset($eligible[$userId])) {
                $base++;
            }
        }
        if ($base < 1) {
            return 0;
        }

        return min(100, (int) round(count($voters) * 100 / $base));
    }

    /**
     * @param array<int, int> $textIds answer id => question id
     * @return array<int, array{COUNT: int, ITEMS: list<string>}>
     */
    private function texts(array $textIds): array
    {
        $grouped = [];
        if ($textIds === []) {
            return $grouped;
        }

        $rows = EventQuestionTable::getList([
            'filter' => [
                '@ANSWER.ANSWER_ID' => array_keys($textIds),
                '=VOTE.VALID' => 'Y',
            ],
            'select' => [
                'QUESTION_ID',
                'AID' => 'ANSWER.ANSWER_ID',
                'TEXT' => 'ANSWER.MESSAGE',
            ],
            'order' => ['ID' => 'ASC'],
        ]);
        while ($row = $rows->fetch()) {
            $text = trim((string) $row['TEXT']);
            if ($text === '') {
                continue;
            }
            $questionId = $textIds[(int) $row['AID']] ?? 0;
            if ($questionId < 1) {
                continue;
            }
            if (!isset($grouped[$questionId])) {
                $grouped[$questionId] = ['COUNT' => 0, 'ITEMS' => []];
            }
            $grouped[$questionId]['COUNT']++;
            if (count($grouped[$questionId]['ITEMS']) < self::TEXT_PREVIEW) {
                $grouped[$questionId]['ITEMS'][] = $text;
            }
        }

        return $grouped;
    }

    /**
     * @return array{radio: array<int, int>, check: array<int, list<int>>, text: array<int, string>}
     */
    private function hasDraft(int $userId, int $voteId): bool
    {
        if ($userId < 1) {
            return false;
        }
        $stored = \CUserOptions::GetOption(self::DRAFT, 'draft_' . $voteId, false, $userId);

        return is_array($stored);
    }

    private function draft(int $userId, int $voteId): array
    {
        $empty = ['radio' => [], 'check' => [], 'text' => []];
        if ($userId < 1) {
            return $empty;
        }
        $stored = \CUserOptions::GetOption(self::DRAFT, 'draft_' . $voteId, [], $userId);
        if (!is_array($stored)) {
            return $empty;
        }
        $empty['radio'] = is_array($stored['radio'] ?? null) ? $stored['radio'] : [];
        $empty['check'] = is_array($stored['check'] ?? null) ? $stored['check'] : [];
        $empty['text'] = is_array($stored['text'] ?? null) ? $stored['text'] : [];

        return $empty;
    }

    /**
     * @param array{radio: array<int, int>, check: array<int, list<int>>, text: array<int, string>} $values
     */
    private function storeDraft(int $userId, int $voteId, array $values): void
    {
        \CUserOptions::SetOption(self::DRAFT, 'draft_' . $voteId, $values, false, $userId);
    }

    private function clearDraft(int $userId, int $voteId): void
    {
        \CUserOptions::DeleteOption(self::DRAFT, 'draft_' . $voteId, false, $userId);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function vote(int $voteId): ?array
    {
        if ($voteId < 1 || !Loader::includeModule('vote')) {
            return null;
        }
        $channelId = $this->channelId();
        if ($channelId < 1) {
            return null;
        }
        $row = VoteTable::getList([
            'filter' => [
                '=ID' => $voteId,
                '=CHANNEL_ID' => $channelId,
                '=ACTIVE' => 'Y',
            ],
            'select' => ['ID', 'TITLE', 'DATE_START', 'DATE_END', 'CHANNEL_ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? $row : null;
    }

    private function channelId(): int
    {
        $row = ChannelTable::getList([
            'filter' => ['=SYMBOLIC_NAME' => self::CHANNEL],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? (int) $row['ID'] : 0;
    }

    private function addChannel(): int
    {
        $siteId = $this->siteId();
        $id = \CVoteChannel::Add([
            'TITLE' => 'Опросы',
            'SYMBOLIC_NAME' => self::CHANNEL,
            'ACTIVE' => 'Y',
            'HIDDEN' => 'N',
            'C_SORT' => 100,
            'VOTE_SINGLE' => 'N',
            'USE_CAPTCHA' => 'N',
            'SITE' => [$siteId],
            'FIRST_SITE_ID' => $siteId,
            'GROUP_ID' => [2 => 2],
        ]);
        $id = (int) $id;
        if ($id < 1) {
            $this->fail('Не удалось создать канал опросов.');
        }

        return $id;
    }

    private function addDemoVote(int $channelId): int
    {
        $start = new DateTime();
        $start->setTime(0, 0, 0);
        $end = new DateTime();
        $end->add('60 days');
        $end->setTime(23, 59, 59);

        $id = \CVote::Add([
            'CHANNEL_ID' => $channelId,
            'C_SORT' => 100,
            'ACTIVE' => 'Y',
            'ANONYMITY' => \Bitrix\Vote\Vote\Anonymity::PUBLICLY,
            'NOTIFY' => 'N',
            'AUTHOR_ID' => 1,
            'DATE_START' => $start,
            'DATE_END' => $end,
            'TITLE' => 'Оценка корпоративного портала',
            'DESCRIPTION' => '',
            'DESCRIPTION_TYPE' => 'text',
            'EVENT1' => self::DEMO_EVENT,
            'UNIQUE_TYPE' => \Bitrix\Vote\Vote\EventLimits::BY_USER_AUTH | \Bitrix\Vote\Vote\EventLimits::BY_USER_ID,
            'OPTIONS' => 0,
            'KEEP_IP_SEC' => 0,
        ]);
        $id = (int) $id;
        if ($id < 1) {
            $this->fail('Не удалось создать демонстрационный опрос.');
        }

        return $id;
    }

    /**
     * @param array{event: string, title: string} $sample
     */
    private function addSampleVote(int $channelId, array $sample, int $offset, bool $open = false): int
    {
        $start = new DateTime();
        $start->setTime(0, 0, 0);
        $start->add('-' . $offset . ' days');
        $end = new DateTime();
        if ($open) {
            $end->add('2 days');
        } else {
            $end->add((40 + $offset) . ' days');
        }
        $end->setTime(23, 59, 59);

        $id = \CVote::Add([
            'CHANNEL_ID' => $channelId,
            'C_SORT' => 100 + $offset,
            'ACTIVE' => 'Y',
            'ANONYMITY' => \Bitrix\Vote\Vote\Anonymity::PUBLICLY,
            'NOTIFY' => 'N',
            'AUTHOR_ID' => 1,
            'DATE_START' => $start,
            'DATE_END' => $end,
            'TITLE' => $sample['title'],
            'DESCRIPTION' => '',
            'DESCRIPTION_TYPE' => 'text',
            'EVENT1' => $sample['event'],
            'UNIQUE_TYPE' => \Bitrix\Vote\Vote\EventLimits::BY_USER_AUTH | \Bitrix\Vote\Vote\EventLimits::BY_USER_ID,
            'OPTIONS' => 0,
            'KEEP_IP_SEC' => 0,
        ]);
        $id = (int) $id;
        if ($id < 1) {
            $this->fail('Не удалось создать демонстрационный опрос.');
        }

        return $id;
    }

    /**
     * @return list<array{event: string, title: string, question: string, answers: list<string>}>
     */
    private function samples(): array
    {
        $answers = ['Да', 'Нет', 'Затрудняюсь ответить'];

        return [
            [
                'event' => 'belveb_survey_sample_01',
                'title' => 'Обед',
                'question' => 'Устраивает ли вас меню столовой?',
                'answers' => $answers,
            ],
            [
                'event' => 'belveb_survey_sample_02',
                'title' => 'ДМС',
                'question' => 'Пользуетесь ли вы программой добровольного медицинского страхования?',
                'answers' => $answers,
            ],
            [
                'event' => 'belveb_survey_sample_03',
                'title' => 'Форма одежды',
                'question' => 'Нужны ли дополнительные рекомендации по деловому стилю?',
                'answers' => $answers,
            ],
            [
                'event' => 'belveb_survey_sample_04',
                'title' => 'Оценка столовой на этой неделе',
                'question' => 'Как вы оцениваете обеды на этой неделе?',
                'answers' => ['Отлично', 'Хорошо', 'Удовлетворительно', 'Плохо'],
            ],
            [
                'event' => 'belveb_survey_sample_05',
                'title' => 'Насколько удобно бронировать переговорные комнаты',
                'question' => 'Удаётся ли вам быстро найти свободную переговорную?',
                'answers' => $answers,
            ],
            [
                'event' => 'belveb_survey_sample_06',
                'title' => 'Какие темы корпоративного обучения вам интересны в следующем квартале',
                'question' => 'Какое направление обучения выбрать в первую очередь?',
                'answers' => ['Клиентский сервис', 'Цифровые инструменты', 'Управление командой'],
            ],
            [
                'event' => 'belveb_survey_sample_07',
                'title' => 'Предложения по улучшению навигации и поиска на корпоративном портале банка',
                'question' => 'Чего не хватает в поиске по порталу?',
                'answers' => ['Скорости', 'Точности', 'Подсказок', 'Фильтров'],
            ],
            [
                'event' => 'belveb_survey_sample_08',
                'title' => 'Опрос сотрудников офиса на проспекте Победителей о графике работы и гибридном формате',
                'question' => 'Какой формат работы вам удобнее?',
                'answers' => ['Офис', 'Гибрид', 'Удалённо'],
            ],
            [
                'event' => 'belveb_survey_sample_09',
                'title' => 'Короткое название и очень длинное продолжение про то, как сотрудники пользуются сервисами, новостями, базой знаний и документами в течение обычного рабочего дня',
                'question' => 'Каким разделом портала вы пользуетесь чаще всего в течение дня?',
                'answers' => ['Сервисы', 'Новости', 'Документы'],
            ],
            [
                'event' => 'belveb_survey_sample_10',
                'title' => 'Нужен ли отдельный раздел для заявок в техническую поддержку, бронирования переговорных и меню столовой на главной странице портала',
                'question' => 'Стоит ли вынести эти действия отдельным блоком на главную?',
                'answers' => $answers,
            ],
        ];
    }

    /**
     * @return list<array{event: string, title: string, questions: list<array{text: string, type: string, required: bool, answers?: list<string>}>}>
     */
    private function finishedSamples(): array
    {
        return [
            [
                'event' => 'belveb_survey_done_01',
                'title' => 'Итоги корпоратива',
                'questions' => [
                    [
                        'text' => 'Как вы оцениваете корпоратив?',
                        'type' => 'radio',
                        'required' => true,
                        'answers' => ['Отлично', 'Хорошо', 'Средне', 'Плохо'],
                    ],
                    [
                        'text' => 'Что запомнилось больше всего?',
                        'type' => 'text',
                        'required' => false,
                    ],
                ],
            ],
            [
                'event' => 'belveb_survey_done_02',
                'title' => 'Опрос по итогам обучения за прошлый квартал: какие форматы занятий оказались полезнее всего',
                'questions' => [
                    [
                        'text' => 'Какой формат обучения был полезнее?',
                        'type' => 'radio',
                        'required' => true,
                        'answers' => ['Очный семинар', 'Онлайн-курс', 'Наставничество'],
                    ],
                    [
                        'text' => 'Какие темы стоит повторить?',
                        'type' => 'checkbox',
                        'required' => false,
                        'answers' => ['Клиентский сервис', 'Продукты банка', 'Инструменты портала'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param list<array{text: string, type: string, required: bool, answers?: list<string>}> $questions
     * @return list<array{id: int, type: string, answers: list<int>, textId: int}>
     */
    private function addSampleQuestions(int $voteId, array $questions): array
    {
        $built = [];
        foreach ($questions as $index => $question) {
            $type = (string) $question['type'];
            $field = QuestionTypes::RADIO;
            $answerType = AnswerTypes::RADIO;
            if ($type === 'checkbox') {
                $field = QuestionTypes::CHECKBOX;
                $answerType = AnswerTypes::CHECKBOX;
            } elseif ($type === 'text') {
                $field = QuestionTypes::COMPATIBILITY;
                $answerType = AnswerTypes::TEXTAREA;
            }
            $questionId = $this->addQuestion(
                $voteId,
                ($index + 1) * 100,
                $question['text'],
                $field,
                !empty($question['required'])
            );
            $answerIds = [];
            $textId = 0;
            if ($type === 'text') {
                $textId = $this->addAnswer($questionId, 100, 'Ответ', $answerType);
            } else {
                foreach ($question['answers'] ?? [] as $answerIndex => $answer) {
                    $answerIds[] = $this->addAnswer($questionId, ($answerIndex + 1) * 100, $answer, $answerType);
                }
            }
            $built[] = [
                'id' => $questionId,
                'type' => $type,
                'answers' => $answerIds,
                'textId' => $textId,
            ];
        }

        return $built;
    }

    /**
     * @param list<array{id: int, type: string, answers: list<int>, textId: int}> $questions
     */
    private function fillFinishedVote(int $voteId, array $questions): int
    {
        global $USER;

        $saved = 0;
        $originalId = (int) $USER->GetID();
        $comments = [
            'Понравилась живая программа.',
            'Хотелось больше времени на общение.',
            'Онлайн-часть удобно пересматривать.',
            'Формат подошёл для рабочего графика.',
        ];
        try {
            foreach ($this->demoVoters() as $index => $userId) {
                $ballot = [];
                foreach ($questions as $question) {
                    if ($question['type'] === 'text') {
                        $ballot['vote_memo_' . $question['textId']] = $comments[$index % count($comments)];
                        continue;
                    }
                    if ($question['answers'] === []) {
                        continue;
                    }
                    $answerId = $question['answers'][$index % count($question['answers'])];
                    if ($question['type'] === 'checkbox') {
                        $ballot['vote_checkbox_' . $question['id']] = [$answerId];
                        continue;
                    }
                    $ballot['vote_radio_' . $question['id']] = $answerId;
                }
                if ($this->voteAs($userId, $voteId, $ballot)) {
                    $saved++;
                }
            }
        } finally {
            $this->restoreUser($originalId);
        }

        return $saved;
    }

    /**
     * @return list<int>
     */
    private function demoVoters(): array
    {
        $ids = [];
        for ($index = 1; $index <= self::DEMO_VOTERS; $index++) {
            $login = 'belveb_survey_voter_' . $index;
            $found = UserTable::getList([
                'filter' => ['=LOGIN' => $login],
                'select' => ['ID', 'ACTIVE'],
                'limit' => 1,
            ])->fetch();
            if (is_array($found)) {
                $id = (int) $found['ID'];
                if (($found['ACTIVE'] ?? 'N') === 'Y') {
                    $this->deactivateDemoVoter($id);
                }
                $ids[] = $id;
                continue;
            }
            $password = bin2hex(random_bytes(16));
            $id = (int) (new \CUser())->Add([
                'LOGIN' => $login,
                'EMAIL' => $login . '@example.com',
                'NAME' => 'Опрос',
                'LAST_NAME' => (string) $index,
                'ACTIVE' => 'N',
                'PASSWORD' => $password,
                'CONFIRM_PASSWORD' => $password,
                'GROUP_ID' => [2],
            ]);
            if ($id < 1) {
                $this->fail('Не удалось создать демонстрационного участника.');
            }
            $ids[] = $id;
        }

        return $ids;
    }

    private function deactivateDemoVoters(): void
    {
        for ($index = 1; $index <= self::DEMO_VOTERS; $index++) {
            $found = UserTable::getList([
                'filter' => [
                    '=LOGIN' => 'belveb_survey_voter_' . $index,
                    '=ACTIVE' => 'Y',
                ],
                'select' => ['ID'],
                'limit' => 1,
            ])->fetch();
            if (!is_array($found)) {
                continue;
            }
            $this->deactivateDemoVoter((int) $found['ID']);
        }
    }

    private function deactivateDemoVoter(int $userId): void
    {
        if (!(new \CUser())->Update($userId, ['ACTIVE' => 'N'])) {
            $this->fail('Не удалось скрыть демонстрационного участника.');
        }
    }

    /**
     * @param array<string, mixed> $ballot
     */
    private function voteAs(int $userId, int $voteId, array $ballot): bool
    {
        global $USER;

        if ((int) $USER->GetID() !== $userId && !$USER->Authorize($userId, false, false, null, false)) {
            return false;
        }
        $current = new \ReflectionProperty(\Bitrix\Vote\User::class, 'instance');
        $current->setValue(null, \Bitrix\Vote\User::loadFromId($userId));
        try {
            return (new \Bitrix\Vote\Vote($voteId))->voteFor($ballot) === true;
        } finally {
            $current->setValue(null, null);
        }
    }

    private function restoreUser(int $userId): void
    {
        global $USER;

        $current = new \ReflectionProperty(\Bitrix\Vote\User::class, 'instance');
        $current->setValue(null, null);
        if ($userId < 1) {
            if ($USER->IsAuthorized()) {
                $USER->Logout();
            }

            return;
        }
        if ((int) $USER->GetID() !== $userId) {
            $USER->Authorize($userId, false, false);
        }
    }

    private function closeVote(int $voteId): void
    {
        $end = new DateTime();
        $end->add('-1 day');
        $end->setTime(23, 59, 59);
        $result = VoteTable::update($voteId, ['DATE_END' => $end]);
        if (!$result->isSuccess()) {
            $this->fail('Не удалось завершить демонстрационный опрос.');
        }
    }

    private function addDemoQuestions(int $voteId): void
    {
        $radio = $this->addQuestion(
            $voteId,
            100,
            'Насколько вам удобно пользоваться корпоративным порталом?',
            QuestionTypes::RADIO,
            true
        );
        foreach ([
            'Очень удобно',
            'Скорее удобно',
            'Нейтрально',
            'Скорее неудобно',
            'Совсем неудобно',
        ] as $index => $message) {
            $this->addAnswer($radio, ($index + 1) * 100, $message, AnswerTypes::RADIO);
        }

        $checks = $this->addQuestion(
            $voteId,
            200,
            'Какими разделами корпоративного портала вы пользуетесь чаще всего?',
            QuestionTypes::CHECKBOX,
            false
        );
        foreach ([
            'Сервисы для сотрудников',
            'Новости компании',
            'База знаний',
            'Обучение и развитие',
            'Документы и регламенты',
            'Корпоративные мероприятия',
        ] as $index => $message) {
            $this->addAnswer($checks, ($index + 1) * 100, $message, AnswerTypes::CHECKBOX);
        }

        $text = $this->addQuestion(
            $voteId,
            300,
            'Что, по вашему мнению, стоит улучшить в корпоративном портале?',
            QuestionTypes::COMPATIBILITY,
            false
        );
        $this->addAnswer($text, 100, 'Ответ', AnswerTypes::TEXTAREA);
    }

    private function addQuestion(int $voteId, int $sort, string $text, int $type, bool $required): int
    {
        $id = \CVoteQuestion::Add([
            'VOTE_ID' => $voteId,
            'ACTIVE' => 'Y',
            'C_SORT' => $sort,
            'QUESTION' => $text,
            'QUESTION_TYPE' => 'text',
            'FIELD_TYPE' => $type,
            'REQUIRED' => $required ? 'Y' : 'N',
            'DIAGRAM' => 'Y',
        ]);
        $id = (int) $id;
        if ($id < 1) {
            $this->fail('Не удалось создать вопрос опроса.');
        }

        return $id;
    }

    private function addAnswer(int $questionId, int $sort, string $text, int $type): int
    {
        $id = (int) \CVoteAnswer::Add([
            'QUESTION_ID' => $questionId,
            'ACTIVE' => 'Y',
            'C_SORT' => $sort,
            'MESSAGE' => $text,
            'FIELD_TYPE' => $type,
        ]);
        if ($id < 1) {
            $this->fail('Не удалось создать вариант ответа.');
        }

        return $id;
    }

    private function voteIdByEvent(int $channelId, string $event): int
    {
        $row = VoteTable::getList([
            'filter' => [
                '=CHANNEL_ID' => $channelId,
                '=EVENT1' => $event,
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? (int) $row['ID'] : 0;
    }

    private function siteId(): string
    {
        $site = \CSite::GetList('sort', 'asc', ['ACTIVE' => 'Y'])->Fetch();
        $siteId = is_array($site) ? (string) ($site['LID'] ?? '') : '';
        if ($siteId === '') {
            throw new RuntimeException('Не найден активный сайт для канала опросов.');
        }

        return $siteId;
    }

    private function phase($start, $end, DateTime $now): string
    {
        $current = $now->getTimestamp();
        if ($current < $this->moment($start)->getTimestamp()) {
            return 'upcoming';
        }
        if ($current > $this->moment($end)->getTimestamp()) {
            return 'finished';
        }

        return 'active';
    }

    private function span($start, $end): string
    {
        return $this->moment($start)->format('d.m.Y') . ' - ' . $this->moment($end)->format('d.m.Y');
    }

    private function moment($value): DateTime
    {
        if ($value instanceof DateTime) {
            return $value;
        }

        return new DateTime((string) $value);
    }

    private function yes($value): bool
    {
        return $value === 'Y' || $value === true || $value === 1 || $value === '1';
    }

    private function fail(string $fallback): void
    {
        global $APPLICATION;
        $exception = $APPLICATION->GetException();
        $message = $fallback;
        if ($exception) {
            $text = trim(strip_tags($exception->GetString()));
            if ($text !== '') {
                $message = $text;
            }
        }

        throw new RuntimeException($message);
    }
}
