<?php

/**
 * Переносит pages/*.php шаблона в публичные PHP-файлы корня сайта.
 * Git autorun при слиянии затирает файлы шаблона, а публичные страницы — нет.
 */

if (defined('INLINE_ABOUT_LIBRARY')) {
    return;
}

if (PHP_SAPI === 'cli') {
    $script = $_SERVER['SCRIPT_FILENAME'] ?? '';
    if ($script === '' || realpath($script) !== realpath(__FILE__)) {
        fwrite(STDERR, "Запускайте этот файл напрямую.\n");
        exit(1);
    }
    $documentRoot = dirname(__DIR__, 2);
    $apply = in_array('--apply', $argv, true);
    $result = inlineAboutPages($documentRoot, $apply);
    echo $result['text'];
    exit($result['ok'] ? 0 : 1);
}

$documentRoot = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
if ($documentRoot === '' || !is_file($documentRoot . '/bitrix/modules/main/include/prolog_before.php')) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Битрикс не найден';
    exit;
}

define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

global $USER;
if (!is_object($USER) || $USER->IsAdmin() !== true) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Нужны права администратора';
    exit;
}

$apply = $_SERVER['REQUEST_METHOD'] === 'POST'
    && (string) ($_POST['apply'] ?? '') === 'Y'
    && function_exists('check_bitrix_sessid')
    && check_bitrix_sessid();

$result = inlineAboutPages($documentRoot, $apply);

header('Content-Type: text/html; charset=UTF-8');
$sessid = function_exists('bitrix_sessid_post') ? bitrix_sessid_post() : '';
echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>Перенос страниц из шаблона</title></head><body>';
echo '<pre>' . htmlspecialchars($result['text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
if ($result['pending'] > 0) {
    echo '<form method="post">';
    echo $sessid;
    echo '<button type="submit" name="apply" value="Y">Записать изменения</button>';
    echo '</form>';
}
echo '</body></html>';
exit;

/**
 * @return array{ok: bool, pending: int, text: string}
 */
function inlineAboutPages(string $documentRoot, bool $apply): array
{
    $resolvedRoot = realpath($documentRoot);
    if ($resolvedRoot === false) {
        return ['ok' => false, 'pending' => 0, 'text' => "Корень сайта не найден\n"];
    }
    $documentRoot = $resolvedRoot;

    $ok = true;
    $skipped = 0;
    $blocked = 0;
    $kept = [];
    $planned = [];
    $written = [];
    $errors = [];
    $pages = findPublicContentFiles($documentRoot);

    if ($pages === []) {
        return ['ok' => false, 'pending' => 0, 'text' => "Публичные PHP-файлы не найдены\n"];
    }

    foreach ($pages as $indexPath) {
        $relative = substr($indexPath, strlen($documentRoot));
        $source = (string) file_get_contents($indexPath);
        $report = inlineOneAboutPage($source, $indexPath, $documentRoot);
        if ($report['status'] === 'skip') {
            $skipped++;
            continue;
        }
        if ($report['status'] === 'keep') {
            $kept[] = $relative . ' — ' . $report['message'];
            continue;
        }
        if ($report['status'] === 'error') {
            $ok = false;
            $blocked++;
            $errors[] = $relative . ' — ' . $report['message'];
            continue;
        }

        $planned[] = $relative . ' ← ' . $report['source'];
        if (!$apply) {
            continue;
        }

        $backupDir = $documentRoot . '/local/tools/backup-inline-pages';
        $backupPath = $backupDir . $relative;
        if (!is_dir(dirname($backupPath)) && !mkdir(dirname($backupPath), 0755, true) && !is_dir(dirname($backupPath))) {
            $ok = false;
            $errors[] = $relative . ' — не удалось создать каталог резервной копии';
            continue;
        }
        if (file_put_contents($backupPath, $source) === false) {
            $ok = false;
            $errors[] = $relative . ' — не удалось сохранить резервную копию';
            continue;
        }
        if (file_put_contents($indexPath, $report['content']) === false) {
            $ok = false;
            $errors[] = $relative . ' — не удалось записать файл';
            continue;
        }

        clearstatcache(true, $indexPath);
        $after = inlineOneAboutPage((string) file_get_contents($indexPath), $indexPath, $documentRoot);
        if ($after['status'] !== 'skip') {
            $ok = false;
            $errors[] = $relative . ' — после записи подключение pages всё ещё на месте';
            continue;
        }
        $written[] = $relative . ' ← ' . $report['source'];
    }

    if ($apply) {
        $lines = [
            'Итог записи',
            'Записано: ' . count($written),
        ];
        foreach ($written as $line) {
            $lines[] = $line;
        }
        $lines[] = 'Ошибки: ' . count($errors);
        foreach ($errors as $line) {
            $lines[] = $line;
        }
        $lines[] = 'Уже без подключения pages: ' . $skipped;
        $lines[] = 'Осталось перенести: ' . (count($planned) - count($written) + $blocked);
        $lines[] = 'Общий код страниц, не переносим: ' . count($kept);
        foreach ($kept as $line) {
            $lines[] = $line;
        }
    } else {
        $lines = [
            'Просмотр, файлы не менялись',
            'К переносу: ' . count($planned),
        ];
        foreach ($planned as $line) {
            $lines[] = $line;
        }
        $lines[] = 'Ошибки: ' . count($errors);
        foreach ($errors as $line) {
            $lines[] = $line;
        }
        $lines[] = 'Уже без подключения pages: ' . $skipped;
        $lines[] = 'Общий код страниц, не переносим: ' . count($kept);
        foreach ($kept as $line) {
            $lines[] = $line;
        }
    }
    $lines[] = '';

    return [
        'ok' => $ok,
        'pending' => $apply ? count($errors) : count($planned),
        'text' => implode("\n", $lines) . "\n",
    ];
}

/**
 * @return list<string>
 */
function findPublicContentFiles(string $documentRoot): array
{
    $skip = ['bitrix', 'local', 'upload', 'vendor', 'node_modules', '.git'];
    $found = [];
    $walk = static function (string $dir) use (&$walk, &$found, $skip, $documentRoot): void {
        $entries = scandir($dir);
        if ($entries === false) {
            return;
        }
        foreach ($entries as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $name;
            if (is_dir($path)) {
                if (in_array($name, $skip, true)) {
                    continue;
                }
                $walk($path);
                continue;
            }
            if (!is_file($path) || !str_ends_with($name, '.php')) {
                continue;
            }
            $real = realpath($path);
            if ($real !== false && isPublicContentFile($real, $documentRoot)) {
                $found[] = $real;
            }
        }
    };
    $walk($documentRoot);
    sort($found);

    return $found;
}

function isPublicContentFile(string $path, string $documentRoot): bool
{
    $prefix = $documentRoot . DIRECTORY_SEPARATOR;
    if (!str_starts_with($path, $prefix)) {
        return false;
    }
    $top = explode(DIRECTORY_SEPARATOR, substr($path, strlen($prefix)), 2)[0];

    return !in_array($top, ['bitrix', 'local', 'upload', 'vendor', 'node_modules', '.git'], true);
}

/**
 * @return array{status: string, message: string, content: string}
 */
function inlineOneAboutPage(string $source, string $indexPath, string $documentRoot): array
{
    $indexReal = realpath($indexPath);
    if ($indexReal === false || !isPublicContentFile($indexReal, $documentRoot)) {
        return ['status' => 'error', 'message' => 'файл вне публичного раздела', 'content' => '', 'source' => ''];
    }

    $includePattern = '/^[ \t]*(include|require)(?:_once)?[ \t]+\$_SERVER\[[\'"]DOCUMENT_ROOT[\'"]\][ \t]*\.[ \t]*SITE_TEMPLATE_PATH[ \t]*\.[ \t]*[\'"](\/pages\/([A-Za-z0-9._-]+\.php))[\'"][ \t]*;[ \t]*\r?\n?/m';
    $includeFilePattern = '/\$APPLICATION->IncludeFile\(\s*SITE_TEMPLATE_PATH\s*\.\s*[\'"](\/pages\/([A-Za-z0-9._-]+\.php))[\'"]\s*,\s*(?:array\s*\(\s*\)|\[\s*\])\s*,\s*(?:array\s*\([^)]*\)|\[[^\]]*\])\s*\)\s*;\s*/s';
    $includeCount = preg_match_all($includePattern, $source, $includeMatches, PREG_SET_ORDER);
    $includeFileCount = preg_match_all($includeFilePattern, $source, $includeFileMatches, PREG_SET_ORDER);
    $total = $includeCount + $includeFileCount;
    if ($total === 0) {
        return ['status' => 'skip', 'message' => 'подключения pages нет', 'content' => '', 'source' => ''];
    }
    if ($total !== 1) {
        return ['status' => 'error', 'message' => 'ожидалось одно подключение pages', 'content' => '', 'source' => ''];
    }

    $pageFile = $includeCount === 1 ? $includeMatches[0][3] : $includeFileMatches[0][2];
    $pattern = $includeCount === 1 ? $includePattern : $includeFilePattern;
    if ($pageFile === 'resource.constructor.php') {
        return [
            'status' => 'keep',
            'message' => 'общий resource.constructor.php, текст страницы в body.php',
            'content' => '',
            'source' => '',
        ];
    }
    if ($pageFile === 'resource.text.php') {
        return [
            'status' => 'keep',
            'message' => 'общий resource.text.php, текст элемента в инфоблоке',
            'content' => '',
            'source' => '',
        ];
    }
    $pageCandidates = glob($documentRoot . '/local/templates/*/pages/' . $pageFile) ?: [];
    $pageCandidates = array_values(array_filter($pageCandidates, 'is_file'));
    if (count($pageCandidates) !== 1) {
        return [
            'status' => 'error',
            'message' => 'файл pages/' . $pageFile . ' не найден однозначно',
            'content' => '',
            'source' => '',
        ];
    }

    $pageReal = realpath($pageCandidates[0]);
    $pagesRoot = realpath($documentRoot . '/local/templates');
    if ($pageReal === false || $pagesRoot === false || !str_starts_with($pageReal, $pagesRoot . DIRECTORY_SEPARATOR)) {
        return ['status' => 'error', 'message' => 'путь pages вышел за шаблон', 'content' => '', 'source' => ''];
    }

    $pageSource = (string) file_get_contents($pageReal);
    $built = buildInlinedPage($pageSource, '/pages/' . $pageFile, $documentRoot);
    if ($built['error'] !== '') {
        return ['status' => 'error', 'message' => $built['error'], 'content' => '', 'source' => ''];
    }

    $updated = preg_replace($pattern, $built['snippet'], $source, 1);
    if (!is_string($updated) || $updated === $source) {
        return ['status' => 'error', 'message' => 'не удалось заменить include', 'content' => '', 'source' => ''];
    }
    if ($built['uses'] !== '') {
        $freshUses = [];
        foreach (preg_split('/\r?\n/', $built['uses']) ?: [] as $useLine) {
            if ($useLine !== '' && !str_contains($updated, $useLine)) {
                $freshUses[] = $useLine;
            }
        }
        if ($freshUses !== []) {
            $updated = insertUseStatements($updated, implode("\n", $freshUses));
            if ($updated === null) {
                return ['status' => 'error', 'message' => 'не удалось перенести use в начало файла', 'content' => '', 'source' => ''];
            }
        }
    }

    return [
        'status' => 'ready',
        'message' => 'будет вставлен ' . substr($pageReal, strlen($documentRoot)),
        'content' => $updated,
        'source' => substr($pageReal, strlen($documentRoot)),
    ];
}

function insertUseStatements(string $source, string $uses): ?string
{
    if (preg_match('/^<\?php\b/', $source, $open, PREG_OFFSET_CAPTURE) !== 1) {
        return null;
    }
    $insertAt = $open[0][1] + strlen($open[0][0]);
    $tail = substr($source, $insertAt);
    if (preg_match('/^(?:\s*declare\s*\(\s*strict_types\s*=\s*[01]\s*\)\s*;)+/s', $tail, $declare) === 1) {
        $insertAt += strlen($declare[0]);
        $tail = substr($source, $insertAt);
    }
    $head = substr($source, 0, $insertAt);
    if (!str_ends_with($head, "\n")) {
        $head .= "\n";
    }
    if (!str_ends_with($uses, "\n")) {
        $uses .= "\n";
    }

    return $head . "\n" . $uses . $tail;
}

/**
 * @return array{error: string, snippet: string, uses: string}
 */
function buildInlinedPage(string $pageSource, string $pageSuffix, string $documentRoot): array
{
    if (!str_starts_with($pageSource, "<?php\n") && !str_starts_with($pageSource, "<?php\r\n")) {
        return ['error' => 'pages-файл должен начинаться с <?php', 'snippet' => '', 'uses' => ''];
    }

    $body = preg_replace('/^<\?php\r?\n/', '', $pageSource, 1);
    if (!is_string($body)) {
        return ['error' => 'не удалось прочитать pages-файл', 'snippet' => '', 'uses' => ''];
    }

    $messagesCall = "\\Bitrix\\Main\\Localization\\Loc::loadMessages(\$_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '" . $pageSuffix . "');";
    $body = str_replace('loadMessages(__FILE__)', 'loadMessages($_SERVER[\'DOCUMENT_ROOT\'] . SITE_TEMPLATE_PATH . \'' . $pageSuffix . '\')', $body);

    $langFiles = glob($documentRoot . '/local/templates/*/lang/*/pages/' . basename($pageSuffix)) ?: [];
    if ($langFiles !== [] && !str_contains($body, 'loadMessages(')) {
        $body = preg_replace(
            '/(if\s*\(!defined\(\'B_PROLOG_INCLUDED\'\)[\s\S]*?die\(\);\s*\}\s*)/',
            "$1\n" . $messagesCall . "\n",
            $body,
            1,
            $count
        );
        if (!is_string($body) || $count !== 1) {
            return ['error' => 'не удалось добавить загрузку языкового файла', 'snippet' => '', 'uses' => ''];
        }
    }

    $prepared = prepareInlinedBody($body);
    if ($prepared['error'] !== '') {
        return ['error' => $prepared['error'], 'snippet' => '', 'uses' => ''];
    }

    $snippet = "do {\n" . $prepared['body'];
    if ($prepared['endsInPhp']) {
        if (!str_ends_with($snippet, "\n")) {
            $snippet .= "\n";
        }
        $snippet .= "} while (false);\n";
    } else {
        $snippet .= "<?php\n} while (false);\n";
    }

    return ['error' => '', 'snippet' => $snippet, 'uses' => $prepared['uses']];
}

/**
 * @return array{error: string, uses: string, body: string, endsInPhp: bool}
 */
function prepareInlinedBody(string $body): array
{
    $tokens = token_get_all("<?php\n" . $body);
    $stack = [];
    $expectFunctionBrace = false;
    $uses = '';
    $out = '';
    $started = false;
    $inPhp = true;

    $count = count($tokens);
    for ($i = 0; $i < $count; $i++) {
        $token = $tokens[$i];
        $id = is_array($token) ? $token[0] : null;
        $text = is_array($token) ? $token[1] : $token;

        if (!$started) {
            if ($id === T_OPEN_TAG) {
                $started = true;
            }
            continue;
        }

        if ($id === T_OPEN_TAG || $id === T_OPEN_TAG_WITH_ECHO) {
            $inPhp = true;
        } elseif ($id === T_CLOSE_TAG) {
            $inPhp = false;
        }

        if ($id === T_FUNCTION || $id === T_FN) {
            $expectFunctionBrace = true;
        } elseif ($text === '{') {
            $stack[] = $expectFunctionBrace ? 'function' : 'block';
            $expectFunctionBrace = false;
        } elseif ($text === '}') {
            array_pop($stack);
        }

        if ($id === T_USE && $stack === [] && !isClosureUse($tokens, $i)) {
            $statement = '';
            for ($j = $i; $j < $count; $j++) {
                $part = $tokens[$j];
                $partText = is_array($part) ? $part[1] : $part;
                $statement .= $partText;
                if ($partText === ';') {
                    $i = $j;
                    break;
                }
            }
            $uses .= trim($statement) . "\n";
            continue;
        }

        if ($id === T_RETURN && !in_array('function', $stack, true)) {
            $k = $i + 1;
            while ($k < $count && is_array($tokens[$k]) && in_array($tokens[$k][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                $k++;
            }
            if ($k < $count && $tokens[$k] === ';') {
                $out .= 'break';
                continue;
            }

            return ['error' => 'верхний return с выражением нельзя переносить как есть', 'uses' => '', 'body' => '', 'endsInPhp' => true];
        }

        $out .= $text;
    }

    return ['error' => '', 'uses' => rtrim($uses), 'body' => $out, 'endsInPhp' => $inPhp];
}

/**
 * @param array<int, array{0: int, 1: string, 2: int}|string> $tokens
 */
function isClosureUse(array $tokens, int $index): bool
{
    for ($i = $index - 1; $i >= 0; $i--) {
        $token = $tokens[$i];
        if (is_array($token) && $token[0] === T_WHITESPACE) {
            continue;
        }

        return $token === ')';
    }

    return false;
}
