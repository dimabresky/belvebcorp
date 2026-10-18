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
