<?php

declare(strict_types=1);

namespace Vts\Core;

/**
 * View renderer for server-rendered pages.
 */
class View
{
    private static string $dir = '';

    public static function dir(): string
    {
        if (self::$dir === '') {
            self::$dir = dirname(__DIR__) . '/views';
            $GLOBALS['vts_config']['views.dir'] = self::$dir;
        }
        return self::$dir;
    }

    public static function render(string $template, array $data = [], string|false|null $layout = null): void
    {
        $templateFile = self::dir() . '/' . $template . '.php';
        if (!is_file($templateFile)) {
            throw new \RuntimeException("View not found: {$template}");
        }

        $content = (function ($__file, $__data) {
            extract($__data, EXTR_SKIP);
            ob_start();
            include $__file;
            return ob_get_clean();
        })($templateFile, $data);

        if ($layout === null) {
            $layout = 'layouts/app';
        }
        if ($layout === false) {
            echo $content;
            return;
        }

        $layoutFile = self::dir() . '/' . $layout . '.php';
        if (is_file($layoutFile)) {
            $layoutData = $data;
            $layoutData['content'] = $content;
            extract($layoutData, EXTR_SKIP);
            include $layoutFile;
        } else {
            echo $content;
        }
    }
}
