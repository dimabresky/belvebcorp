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
    public const KIND_EXTERNAL = 'external';

    public const KIND_TEXT = 'text';

    public const KIND_PAGE = 'page';

    private const IMAGE_ROOT = '/local/templates/belvebcorp/images/';

    public function __construct(private string $documentRoot)
    {
    }

    public static function code(string $code): bool
    {
        return preg_match('/^[a-z0-9](?:[a-z0-9-]{0,78}[a-z0-9])?$/', $code) === 1
            && !str_contains($code, '--');
    }

    public static function kind(string $xmlId): string
    {
        return match ($xmlId) {
            self::KIND_TEXT => self::KIND_TEXT,
            self::KIND_PAGE, 'Y' => self::KIND_PAGE,
            default => self::KIND_EXTERNAL,
        };
    }

    public static function isPortal(string $xmlId): bool
    {
        $kind = self::kind($xmlId);

        return $kind === self::KIND_TEXT || $kind === self::KIND_PAGE;
    }

    public static function kindOf(string $xmlId, string $enumId): string
    {
        if ($xmlId !== '') {
            return self::kind($xmlId);
        }
        if ($enumId === '' || preg_match('/^[1-9][0-9]*$/', $enumId) !== 1) {
            return self::KIND_EXTERNAL;
        }
        $row = \CIBlockPropertyEnum::GetByID($enumId);

        return self::kind(is_array($row) ? (string) ($row['XML_ID'] ?? '') : '');
    }

    public function ready(string $code): bool
    {
        if (!self::code($code)) {
            return false;
        }
        $resources = $this->resourcesDir();
        if ($resources === null || $this->templateDir() === null) {
            return false;
        }
        $target = $resources . DIRECTORY_SEPARATOR . $code;
        if (is_link($target)) {
            return false;
        }
        if (is_dir($target) || $this->archivePath($code) !== null) {
            return true;
        }

        return !file_exists($target) && is_writable($resources);
    }

    /**
     * Puts /resources/<code>/ into the archive. A later constructor choice unpacks the same folder.
     */
    public function archive(string $code): bool
    {
        $resources = $this->resourcesDir();
        $source = $this->pageDir($code);
        if ($resources === null || $source === null) {
            return $source === null && self::code($code);
        }
        $root = $this->archiveRoot();
        if ($root === null) {
            return false;
        }
        $target = $root . DIRECTORY_SEPARATOR . $code;
        if (!$this->removeDir($target, $root)) {
            return false;
        }

        return $this->moveDir($source, $target);
    }

    /**
     * @return true when /resources/<code>/ is present afterwards
     */
    public function restore(string $code): bool
    {
        $resources = $this->resourcesDir();
        $live = $this->pageDir($code);
        if ($resources === null) {
            return false;
        }
        if ($live !== null) {
            return true;
        }
        $target = $resources . DIRECTORY_SEPARATOR . $code;
        if (file_exists($target) || is_link($target)) {
            return false;
        }
        $archived = $this->archivePath($code);
        if ($archived !== null) {
            return $this->moveDir($archived, $target);
        }
        $legacy = $resources . DIRECTORY_SEPARATOR . '.kept-' . $code;
        if (is_dir($legacy) && !is_link($legacy)) {
            return $this->moveDir($legacy, $target);
        }

        return false;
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

    private function pageDir(string $code): ?string
    {
        if (!self::code($code)) {
            return null;
        }
        $resources = $this->resourcesDir();
        if ($resources === null) {
            return null;
        }
        $path = $resources . DIRECTORY_SEPARATOR . $code;
        if (is_link($path) || !is_dir($path)) {
            return null;
        }
        $real = realpath($path);
        $prefix = $resources . DIRECTORY_SEPARATOR;
        if ($real === false || $real !== $path || !str_starts_with($real . DIRECTORY_SEPARATOR, $prefix)) {
            return null;
        }

        return $real;
    }

    private function archiveRoot(): ?string
    {
        $archive = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'page-archive';
        if (is_link($archive)) {
            return null;
        }
        if (!is_dir($archive) && !mkdir($archive, 0755, true)) {
            return null;
        }
        $guard = $archive . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($guard)) {
            file_put_contents($guard, "Require all denied\nDeny from all\n", LOCK_EX);
        }
        $real = realpath($archive);
        $parent = realpath(dirname($archive));
        if ($real === false || $parent === false || !str_starts_with($real . DIRECTORY_SEPARATOR, $parent . DIRECTORY_SEPARATOR)) {
            return null;
        }
        $this->takeLegacyArchives($real);

        return $real;
    }

    private function takeLegacyArchives(string $archive): void
    {
        $upload = realpath($this->documentRoot . DIRECTORY_SEPARATOR . 'upload' . DIRECTORY_SEPARATOR . 'belveb-resource-pages');
        if ($upload === false || !is_dir($upload) || is_link($upload)) {
            return;
        }
        $names = scandir($upload);
        if ($names === false) {
            return;
        }
        foreach ($names as $name) {
            if (!self::code($name)) {
                continue;
            }
            $from = $upload . DIRECTORY_SEPARATOR . $name;
            $to = $archive . DIRECTORY_SEPARATOR . $name;
            if (is_link($from) || !is_dir($from) || file_exists($to) || is_link($to)) {
                continue;
            }
            $this->moveDir($from, $to);
        }
    }

    private function archivePath(string $code): ?string
    {
        if (!self::code($code)) {
            return null;
        }
        $root = $this->archiveRoot();
        if ($root === null) {
            return null;
        }
        $path = $root . DIRECTORY_SEPARATOR . $code;
        if (is_link($path) || !is_dir($path)) {
            return null;
        }
        $real = realpath($path);
        if ($real === false || !str_starts_with($real . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $real;
    }

    private function moveDir(string $from, string $to): bool
    {
        if (is_link($from) || is_link($to) || !is_dir($from) || file_exists($to)) {
            return false;
        }
        if (rename($from, $to)) {
            return true;
        }
        if (!mkdir($to, 0755)) {
            return false;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        $prefix = rtrim($from, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        foreach ($iterator as $item) {
            $path = $item->getPathname();
            if (is_link($path) || !str_starts_with($path, $prefix)) {
                $this->removeDir($to, dirname($to));

                return false;
            }
            $relative = substr($path, strlen($prefix));
            if ($relative === '' || str_contains($relative, '..')) {
                $this->removeDir($to, dirname($to));

                return false;
            }
            $target = $to . DIRECTORY_SEPARATOR . $relative;
            if ($item->isDir()) {
                if (!is_dir($target) && !mkdir($target, 0755)) {
                    $this->removeDir($to, dirname($to));

                    return false;
                }
                continue;
            }
            if (!$item->isFile() || !copy($path, $target)) {
                $this->removeDir($to, dirname($to));

                return false;
            }
        }
        if (!$this->removeDir($from, dirname($from))) {
            return false;
        }

        return is_dir($to);
    }

    private function removeDir(string $path, string $parent): bool
    {
        if (!file_exists($path)) {
            return true;
        }
        $root = realpath($parent);
        $real = realpath($path);
        if ($root === false || $real === false || is_link($path) || !is_dir($real)) {
            return false;
        }
        $prefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($real . DIRECTORY_SEPARATOR, $prefix) || $real === $root) {
            return false;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($real, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $itemPath = $item->getPathname();
            if (!str_starts_with($itemPath, $real . DIRECTORY_SEPARATOR)) {
                return false;
            }
            if ($item->isLink() || $item->isFile()) {
                if (!unlink($itemPath)) {
                    return false;
                }
            } elseif ($item->isDir() && !rmdir($itemPath)) {
                return false;
            }
        }

        return rmdir($real);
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
