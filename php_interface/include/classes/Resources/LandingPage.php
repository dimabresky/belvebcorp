<?php

namespace Belveb\Resources;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Copies the landing template to /resources/<code>/ once.
 * An existing file or directory is left untouched.
 */
final class LandingPage
{
    private const IMAGE_ROOT = '/local/templates/belvebcorp/images/';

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
        $template = $this->templateDir();
        if ($resources === null || $template === null) {
            return 'rejected';
        }

        $target = $resources . DIRECTORY_SEPARATOR . $code;
        if (file_exists($target) || is_link($target)) {
            return 'exists';
        }

        $stage = $resources . DIRECTORY_SEPARATOR . '.landing-' . bin2hex(random_bytes(8));
        if (file_exists($stage) || !mkdir($stage, 0755)) {
            $this->removeStage($resources, $stage);

            return 'rejected';
        }

        if (!$this->copyTemplate($template, $stage, $code)) {
            $this->removeStage($resources, $stage);

            return 'rejected';
        }

        $title = $this->title($title);
        $files = [
            'index.php' => $this->index($code, $title),
            '.section.php' => $this->section($title),
        ];
        foreach ($files as $name => $contents) {
            if (file_put_contents($stage . DIRECTORY_SEPARATOR . $name, $contents, LOCK_EX) === false) {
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

    private function templateDir(): ?string
    {
        $path = __DIR__ . '/../../resources/landing-template';
        if (is_link($path)) {
            return null;
        }
        $real = realpath($path);
        if ($real === false || !is_dir($real) || !is_file($real . '/body.php')) {
            return null;
        }

        return $real;
    }

    private function copyTemplate(string $template, string $stage, string $code): bool
    {
        $prefix = rtrim($template, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($template, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $path = $item->getPathname();
            if (!str_starts_with($path, $prefix) || is_link($path)) {
                return false;
            }
            $relative = substr($path, strlen($prefix));
            if ($relative === '' || str_contains($relative, '..') || basename($relative)[0] === '.') {
                continue;
            }
            $target = $stage . DIRECTORY_SEPARATOR . $relative;
            if ($item->isDir()) {
                if (!is_dir($target) && !mkdir($target, 0755)) {
                    return false;
                }
                continue;
            }
            if (!$item->isFile()) {
                return false;
            }
            $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
            if (!in_array($extension, ['php', 'png', 'svg', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
                continue;
            }
            $contents = file_get_contents($path);
            if ($contents === false) {
                return false;
            }
            if ($extension === 'php') {
                $contents = $this->rewrite($contents, $code);
                if ($contents === null) {
                    return false;
                }
            }
            if (file_put_contents($target, $contents, LOCK_EX) === false) {
                return false;
            }
        }

        return is_file($stage . '/body.php') && is_dir($stage . '/tabs') && is_dir($stage . '/images');
    }

    private function rewrite(string $contents, string $code): ?string
    {
        $from = [
            self::IMAGE_ROOT . 'everest/',
            self::IMAGE_ROOT . 'belvebvolna/',
        ];
        $to = [
            '/resources/' . $code . '/images/everest/',
            '/resources/' . $code . '/images/belvebvolna/',
        ];
        $rewritten = preg_replace_callback(
            '/[A-Za-z0-9+\/=]{40,}/',
            static function (array $match) use ($from, $to): string {
                $raw = base64_decode($match[0], true);
                if ($raw === false || !str_contains($raw, self::IMAGE_ROOT)) {
                    return $match[0];
                }

                return base64_encode(str_replace($from, $to, $raw));
            },
            $contents
        );
        if (!is_string($rewritten)) {
            return null;
        }

        return str_replace('__CODE__', $code, $rewritten);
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

    private function removeStage(string $resources, string $stage): void
    {
        $prefix = rtrim($resources, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($stage, $prefix)) {
            return;
        }
        $name = substr($stage, strlen($prefix));
        if (preg_match('/^\.landing-[a-f0-9]{16}$/', $name) !== 1 || is_link($stage) || !is_dir($stage)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($stage, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $path = $item->getPathname();
            if (!str_starts_with($path, $stage . DIRECTORY_SEPARATOR)) {
                return;
            }
            if ($item->isLink() || $item->isFile()) {
                unlink($path);
            } elseif ($item->isDir()) {
                rmdir($path);
            }
        }
        rmdir($stage);
    }
}
