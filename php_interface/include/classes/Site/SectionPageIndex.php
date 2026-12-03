<?php

namespace Belveb\Site;

/**
 * Document-root index.php stubs for main sections.
 * Bitrix static search indexing reads a literal SetTitle() in these files, not in /local includes.
 */
final class SectionPageIndex
{
    /** @var list<string> */
    public const SECTION_CODES = [
        'about',
        'resources',
        'surveys',
        'employers',
    ];

    /**
     * @return array{title: string, relativePath: string|null}|null
     */
    public static function definition(string $code): ?array
    {
        $map = [
            'about' => [
                'title' => 'О банке',
                'relativePath' => '/pages/about.php',
            ],
            'resources' => [
                'title' => 'Ресурсы',
                'relativePath' => '/pages/resources.php',
            ],
            'surveys' => [
                'title' => 'Опросы',
                'relativePath' => '/pages/surveys.php',
            ],
            'employers' => [
                'title' => 'Работники',
                'relativePath' => null,
            ],
        ];

        return $map[$code] ?? null;
    }

    public static function indexPhp(string $code): ?string
    {
        $def = self::definition($code);
        if ($def === null) {
            return null;
        }

        $title = (string) $def['title'];
        $head = "<?php\n\nrequire \$_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';\n\n"
            . '$APPLICATION->SetTitle(' . var_export($title, true) . ");\n\n";

        if ($def['relativePath'] !== null) {
            $include = "include \$_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . "
                . var_export((string) $def['relativePath'], true) . ";\n\n";

            return $head . $include
                . "require \$_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';\n";
        }

        return $head
            . "\$APPLICATION->IncludeComponent('belveb:employers.directory', '', [], false);\n\n"
            . "require \$_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';\n";
    }
}