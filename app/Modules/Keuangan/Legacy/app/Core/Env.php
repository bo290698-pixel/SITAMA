<?php

namespace Core;

class Env
{
    protected static $data = [];

    public static function load($path)
    {
        if (!file_exists($path)) {
            return false;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;

            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);

            // Strip quotes if present
            if (preg_match('/^"(.*)"$/', $value, $matches) || preg_match("/^'(.*)'$/", $value, $matches)) {
                $value = $matches[1];
            }

            static::$data[$name] = $value;
            putenv("$name=$value");
            $_ENV[$name] = $value;
        }
    }

    public static function get($key, $default = null)
    {
        return static::$data[$key] ?? getenv($key) ?? $default;
    }
}
