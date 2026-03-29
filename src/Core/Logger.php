<?php

declare(strict_types=1);

namespace App\Core;

class Logger
{
    protected static function logFile(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'app.log';
    }

    public static function write(string $level, string $message): void
    {
        $line = sprintf("[%s] %s: %s\n", date('c'), $level, $message);
        $path = self::logFile();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
    }

    public static function error(string $message): void
    {
        self::write('ERROR', $message);
    }

    public static function info(string $message): void
    {
        self::write('INFO', $message);
    }
}
