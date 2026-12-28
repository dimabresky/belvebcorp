<?php

if (!function_exists('belvebTemplateImage')) {
    /**
     * Public URL of a file in the site template images directory.
     */
    function belvebTemplateImage(string $file): string
    {
        return htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/images/' . $file);
    }
}

if (!function_exists('belvebEnv')) {
    /**
     * Raw value of a local/.env variable, or an empty string when it is absent.
     */
    function belvebEnv(string $name): string
    {
        static $map = null;
        if (!is_array($map)) {
            $map = [];
            $root = dirname(__DIR__, 2);
            $realRoot = realpath($root);
            $path = $root . DIRECTORY_SEPARATOR . '.env';
            $realFile = ($realRoot !== false && is_file($path)) ? realpath($path) : false;
            $prefix = ($realRoot !== false) ? $realRoot . DIRECTORY_SEPARATOR : '';
            if ($realFile !== false && $prefix !== '' && str_starts_with($realFile, $prefix)) {
                $size = filesize($realFile);
                $raw = ($size !== false && $size <= 65536) ? file_get_contents($realFile) : false;
                if ($size === false || $size > 65536) {
                    error_log('belveb env file is missing or larger than 64KB');
                }
                if (is_string($raw)) {
                    foreach (preg_split("/\r\n|\n|\r/", $raw) as $line) {
                        $line = trim($line);
                        if ($line === '' || str_starts_with($line, '#')) {
                            continue;
                        }
                        if (str_starts_with($line, 'export ')) {
                            $line = trim(substr($line, 7));
                        }
                        $eq = strpos($line, '=');
                        if ($eq === false) {
                            continue;
                        }
                        $key = trim(substr($line, 0, $eq));
                        if (preg_match('/^[A-Z0-9_]+$/', $key) !== 1) {
                            continue;
                        }
                        $value = trim(substr($line, $eq + 1));
                        if (strlen($value) >= 2) {
                            $quote = $value[0];
                            if (($quote === '"' || $quote === "'") && str_ends_with($value, $quote)) {
                                $value = substr($value, 1, -1);
                            }
                        }
                        $map[$key] = $value;
                    }
                }
            } elseif ($realRoot !== false && is_file($path)) {
                error_log('belveb env file is outside the local directory');
            }
        }

        if (preg_match('/^[A-Z0-9_]+$/', $name) !== 1) {
            return '';
        }

        if (array_key_exists($name, $map) && $map[$name] !== '') {
            return $map[$name];
        }

        $fromEnv = getenv($name);
        if (is_string($fromEnv) && $fromEnv !== '') {
            return $fromEnv;
        }

        return $map[$name] ?? '';
    }
}

if (!function_exists('belvebAvatar')) {
    /**
     * Circle with a photo, or initials on a palette color when the photo is missing.
     *
     * @param array<string, mixed> $view
     */
    function belvebAvatar(array $view, int $size, string $class = ''): void
    {
        $size = max(1, $size);
        $bg = belvebAvatarHex((string) ($view['bg'] ?? ''));
        $text = belvebAvatarHex((string) ($view['text'] ?? ''));
        $photo = (string) ($view['photo'] ?? '');
        $initials = (string) ($view['initials'] ?? '');
        $alt = (string) ($view['alt'] ?? '');
        $color = (string) ($view['color'] ?? '');
        $classes = trim('belveb-avatar ' . $class);
        $style = '--avatar-size:' . $size . 'px';
        if ($bg !== '' && $text !== '') {
            $style .= ';background:' . $bg . ';color:' . $text;
        }
        $altAttr = htmlspecialcharsbx($alt);
        $role = $photo === '' ? ' role="img" aria-label="' . $altAttr . '"' : '';
        if (!defined('BELVEB_AVATAR_FALLBACK')) {
            define('BELVEB_AVATAR_FALLBACK', true);
            echo '<script>function belvebAvatarFallback(img){var root=img.parentNode;if(!root){return;}img.remove();root.setAttribute("role","img");root.setAttribute("aria-label",root.getAttribute("data-avatar-alt")||"");}</script>';
        }
        $photoFlag = $photo !== '' && !str_contains($photo, '..') ? '1' : '0';
        echo '<span class="' . htmlspecialcharsbx($classes) . '" style="' . htmlspecialcharsbx($style) . '" data-avatar data-avatar-photo="' . $photoFlag . '" data-avatar-color="' . htmlspecialcharsbx($color) . '" data-avatar-initials="' . htmlspecialcharsbx($initials) . '" data-avatar-alt="' . $altAttr . '"' . $role . '>';
        if ($photo !== '' && !str_contains($photo, '..')) {
            echo '<img src="' . htmlspecialcharsbx($photo) . '" alt="' . $altAttr . '" loading="lazy" onerror="belvebAvatarFallback(this)">';
        }
        if ($initials !== '') {
            echo '<span aria-hidden="true">' . htmlspecialcharsbx($initials) . '</span>';
        } else {
            echo '<img class="belveb-avatar__mark" src="' . belvebTemplateImage('icon-user.svg') . '" alt="">';
        }
        echo '</span>';
    }
}

if (!function_exists('belvebAvatarFrame')) {
    /**
     * Avatar with an optional birthday ring. Decorations sit outside the photo.
     *
     * @param array<string, mixed> $view
     */
    function belvebAvatarFrame(array $view, int $size, string $kind = '', string $class = ''): void
    {
        $size = max(1, $size);
        if ($kind === 'auto') {
            $kind = !empty($view['birthday']) ? 'birthday' : '';
        }
        $classes = 'belveb-avatar-frame';
        if ($kind === 'birthday') {
            $classes .= ' belveb-avatar-frame--birthday';
        }
        if ($class !== '') {
            $classes .= ' ' . $class;
        }
        echo '<span class="' . htmlspecialcharsbx($classes) . '" style="' . htmlspecialcharsbx('--avatar-size:' . $size . 'px') . '" data-avatar-frame="' . htmlspecialcharsbx($kind) . '">';
        belvebAvatar($view, $size);
        if ($kind === 'birthday' && $size >= 48) {
            echo '<img class="belveb-avatar-frame__decor belveb-avatar-frame__decor--tr" src="' . belvebTemplateImage('birthday/decor-gift.webp') . '" alt="" aria-hidden="true">';
            echo '<img class="belveb-avatar-frame__decor belveb-avatar-frame__decor--bl" src="' . belvebTemplateImage('birthday/decor-cake.webp') . '" alt="" aria-hidden="true">';
        }
        echo '</span>';
    }
}

if (!function_exists('belvebAvatarHex')) {
    function belvebAvatarHex(string $value): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1 ? $value : '';
    }
}
