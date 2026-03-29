<?php

declare(strict_types=1);

namespace App\Core;

class View
{
    /** @var array<string, string> */
    protected static array $sections = [];

    /** @var list<string> */
    protected static array $sectionStack = [];

    protected static function viewsPath(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR;
    }

    public static function render(string $view, array $data = [], string $layout = 'layouts/main'): void
    {
        extract($data, EXTR_SKIP);

        ob_start();
        require self::viewsPath() . $view . '.php';
        $content = ob_get_clean();

        self::$sections['content'] = $content;

        require self::viewsPath() . $layout . '.php';
    }

    public static function partial(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require self::viewsPath() . $view . '.php';
    }

    public static function start(string $name): void
    {
        self::$sectionStack[] = $name;
        ob_start();
    }

    public static function end(): void
    {
        $name = array_pop(self::$sectionStack);
        if ($name !== null) {
            self::$sections[$name] = (string) ob_get_clean();
        }
    }

    public static function yield(string $name, string $default = ''): void
    {
        echo self::$sections[$name] ?? $default;
    }

    public static function reset(): void
    {
        self::$sections = [];
        self::$sectionStack = [];
    }
}
