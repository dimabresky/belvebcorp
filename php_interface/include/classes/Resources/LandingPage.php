<?php

namespace Belveb\Resources;

use Belveb\Landing\Payload;

/**
 * Creates /resources/<code>/ once. An existing file or directory is left untouched.
 */
final class LandingPage
{
    public function __construct(private string $documentRoot)
    {
    }

    public static function code(string $code): bool
    {
        return preg_match('/^[a-z0-9](?:[a-z0-9-]{0,78}[a-z0-9])?$/', $code) === 1
            && !str_contains($code, '--');
    }

    /**
     * @return 'created'|'exists'|'rejected'
     */
    public function create(string $code, string $title): string
    {
        if (!self::code($code)) {
            return 'rejected';
        }

        $resources = $this->resourcesDir();
        if ($resources === null) {
            return 'rejected';
        }

        $target = $resources . DIRECTORY_SEPARATOR . $code;
        if (file_exists($target) || is_link($target)) {
            return 'exists';
        }

        $stage = $resources . DIRECTORY_SEPARATOR . '.landing-' . bin2hex(random_bytes(8));
        if (file_exists($stage) || !mkdir($stage, 0755) || !mkdir($stage . DIRECTORY_SEPARATOR . 'tabs', 0755)) {
            $this->removeStage($resources, $stage);

            return 'rejected';
        }

        $title = $this->title($title);
        $files = [
            'index.php' => $this->index($code, $title),
            '.section.php' => $this->section($title),
            'body.php' => $this->body($code, $title),
            'tabs/tab_1.php' => $this->tab($this->description($title)),
            'tabs/tab_2.php' => $this->tab($this->materials()),
        ];
        foreach ($files as $name => $contents) {
            $path = $stage . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name);
            if (file_put_contents($path, $contents, LOCK_EX) === false) {
                $this->removeStage($resources, $stage);

                return 'rejected';
            }
        }

        if (file_exists($target) || is_link($target) || !rename($stage, $target)) {
            $this->removeStage($resources, $stage);

            return file_exists($target) || is_link($target) ? 'exists' : 'rejected';
        }

        return 'created';
    }

    private function resourcesDir(): ?string
    {
        $root = realpath($this->documentRoot);
        if ($root === false) {
            return null;
        }

        $resources = $root . DIRECTORY_SEPARATOR . 'resources';
        $real = realpath($resources);
        if ($real === false || !is_dir($real) || is_link($resources)) {
            return null;
        }

        $prefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($real . DIRECTORY_SEPARATOR, $prefix)) {
            return null;
        }

        return $real;
    }

    private function title(string $title): string
    {
        $title = trim(strip_tags($title));
        if ($title === '') {
            $title = 'Страница ресурса';
        }

        return mb_substr($title, 0, 180);
    }

    private function index(string $code, string $title): string
    {
        return "<?php\n\nrequire \$_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';\n\n"
            . '$APPLICATION->SetTitle(' . var_export($title, true) . ");\n"
            . '$belvebResourceLanding = ' . var_export(['CODE' => $code], true) . ";\n\n"
            . "include \$_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/pages/resource.constructor.php';\n\n"
            . "require \$_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';\n";
    }

    private function section(string $title): string
    {
        return "<?php\n\n\$sSectionName = " . var_export($title, true) . ";\n\$arDirProperties = [];\n";
    }

    private function body(string $code, string $title): string
    {
        $promo = $this->call('belveb:resource.promo', '', [
            'THEME' => 'hero',
            'FILL' => 'gradient',
            'TITLE' => $title,
            'TITLE_COLOR' => '#FFFFFF',
        ]);

        return "<?php\n\nif (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {\n    die();\n}\n\n"
            . "/** @global CMain \$APPLICATION */\n"
            . "\$belvebResourceCode = " . var_export($code, true) . ";\n?>\n"
            . "<div class=\"flex w-full flex-col gap-6\">\n    <?php\n    " . $promo . "    ?>\n"
            . "    <div data-resource-tabs>\n        <?php\n"
            . "        \$belvebResourceTabs = \$APPLICATION->IncludeComponent(\n"
            . "            'belveb:resource.tabs',\n"
            . "            '',\n"
            . "            [\n"
            . "                'TABS_DIR' => \$_SERVER['DOCUMENT_ROOT'] . '/resources/' . \$belvebResourceCode . '/tabs',\n"
            . "                'TAB_NAME' => [\n"
            . "                    'Описание',\n"
            . "                    'Материалы',\n"
            . "                ],\n"
            . "                'INCLUDE_PANELS' => 'N',\n"
            . "            ],\n"
            . "            false,\n"
            . "            [],\n"
            . "            true\n"
            . "        );\n"
            . "        \$belvebResourcePanels = is_array(\$belvebResourceTabs['TABS'] ?? null) ? \$belvebResourceTabs['TABS'] : [];\n"
            . "        foreach (\$belvebResourcePanels as \$belvebResourceIndex => \$belvebResourceTab) {\n"
            . "            if (!is_array(\$belvebResourceTab) || !class_exists('BelvebResourceTabs')) {\n"
            . "                continue;\n"
            . "            }\n"
            . "            \$belvebResourceFile = BelvebResourceTabs::panelFile((string) (\$belvebResourceTab['PATH'] ?? ''));\n"
            . "            if (\$belvebResourceFile === null) {\n"
            . "                continue;\n"
            . "            }\n"
            . "            ?>\n"
            . "            <div role=\"tabpanel\" data-resource-panel=\"<?= (int) \$belvebResourceIndex ?>\"<?= (int) \$belvebResourceIndex === 0 ? '' : ' class=\"hidden\"' ?>>\n"
            . "                <?php include \$belvebResourceFile; ?>\n"
            . "            </div>\n"
            . "            <?php\n"
            . "        }\n"
            . "        ?>\n    </div>\n</div>\n";
    }

    /**
     * @param array<string, mixed> $params
     */
    private function call(string $component, string $template, array $params): string
    {
        return "\$APPLICATION->IncludeComponent(\n            "
            . var_export($component, true) . ",\n            "
            . var_export($template, true) . ",\n            "
            . var_export($params, true)
            . ",\n            false\n        );\n";
    }

    /**
     * @param list<string> $calls
     */
    private function tab(array $calls): string
    {
        return "<?php\n\nif (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {\n    die();\n}\n\n"
            . "/** @global CMain \$APPLICATION */\n?>\n<div class=\"flex flex-col gap-10\">\n    <?php\n    "
            . implode("    ", $calls)
            . "    ?>\n</div>\n";
    }

    /**
     * @return list<string>
     */
    private function description(string $title): array
    {
        $safe = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return [
            $this->call('belveb:landing', 'text.html', [
                'ITEMS' => Payload::encode([
                    'html' => '<p>Это тестовый текст страницы «' . $safe . '». Замените его своим содержанием или добавьте на вкладку другой блок landing.</p>',
                ]),
            ]),
            $this->call('belveb:landing', 'steps.number', [
                'ITEMS' => Payload::encode([
                    'title' => 'Как устроена страница',
                    'subtitle' => '<p>Три шага, чтобы заменить тестовые блоки.</p>',
                    'gradient_start' => '#93A3F9',
                    'gradient_end' => '#5B78FB',
                    'gradient_radial' => false,
                    'items' => [
                        ['number' => '1', 'name' => 'Откройте вкладку', 'subtitle' => 'В режиме правки выберите нужную вкладку страницы.'],
                        ['number' => '2', 'name' => 'Измените блок', 'subtitle' => 'У тестового компонента уже заполнены параметры.'],
                        ['number' => '3', 'name' => 'Добавьте компонент', 'subtitle' => 'На вкладку можно поставить любой созданный компонент landing.'],
                    ],
                    'desc' => '',
                    'anchor' => '',
                ]),
            ]),
        ];
    }

    /**
     * @return list<string>
     */
    private function materials(): array
    {
        return [
            $this->call('belveb:landing', 'cards.number', [
                'ITEMS' => Payload::encode([
                    'title' => 'Материалы',
                    'items' => [
                        [
                            'sort' => '10',
                            'name' => 'Первая карточка',
                            'number' => '01',
                            'text' => 'Тестовое описание. Замените текст, число и фон в параметрах компонента.',
                            'background' => 'linear-gradient(135deg, #5B78FB 0%, #93A3F9 100%)',
                        ],
                        [
                            'sort' => '20',
                            'name' => 'Вторая карточка',
                            'number' => '02',
                            'text' => 'Ещё один заполненный пример. Карточку можно удалить или дополнить.',
                            'background' => 'linear-gradient(135deg, #333740 0%, #6177F3 100%)',
                        ],
                    ],
                ]),
            ]),
            $this->call('belveb:landing', 'faq.list', [
                'ITEMS' => Payload::encode([
                    'items' => [
                        [
                            'question' => 'Это уже настоящая страница?',
                            'answer' => 'Да. Папка создана один раз. Повторное сохранение элемента её не перезаписывает.',
                        ],
                        [
                            'question' => 'Как добавить свой блок?',
                            'answer' => 'В режиме правки добавьте на вкладку компонент landing и заполните его параметры.',
                        ],
                    ],
                ]),
            ]),
        ];
    }

    private function removeStage(string $resources, string $stage): void
    {
        $prefix = rtrim($resources, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($stage, $prefix)) {
            return;
        }
        $name = substr($stage, strlen($prefix));
        if (preg_match('/^\.landing-[a-f0-9]{16}$/', $name) !== 1) {
            return;
        }
        if (is_link($stage)) {
            unlink($stage);

            return;
        }
        if (!is_dir($stage)) {
            return;
        }

        $tabs = $stage . DIRECTORY_SEPARATOR . 'tabs';
        if (is_dir($tabs) && !is_link($tabs)) {
            foreach (scandir($tabs) ?: [] as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $path = $tabs . DIRECTORY_SEPARATOR . $item;
                if (is_file($path) || is_link($path)) {
                    unlink($path);
                }
            }
            rmdir($tabs);
        }
        foreach (scandir($stage) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $stage . DIRECTORY_SEPARATOR . $item;
            if (is_file($path) || is_link($path)) {
                unlink($path);
            }
        }
        rmdir($stage);
    }
}
