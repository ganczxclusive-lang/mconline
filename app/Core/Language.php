<?php
declare(strict_types=1);

namespace App\Core;

final class Language
{
    private static string $current = 'ru';
    /** @var array<string, string> */
    private static array $messages = [];

    public static function load(string $code): void
    {
        $allowed = ['ru', 'en'];
        $safe = in_array($code, $allowed, true) ? $code : 'ru';
        self::$current = $safe;

        $fallbackFile = BASE_PATH . '/resources/lang/ru.php';
        $fallback = is_file($fallbackFile) ? (array)(require $fallbackFile) : [];

        $targetFile = BASE_PATH . '/resources/lang/' . $safe . '.php';
        $target = ($safe !== 'ru' && is_file($targetFile)) ? (array)(require $targetFile) : [];

        self::$messages = array_merge($fallback, $target);
    }

    public static function current(): string
    {
        return self::$current;
    }

    public static function get(string $key, ?string $fallback = null): string
    {
        return self::$messages[$key] ?? $fallback ?? $key;
    }
}
