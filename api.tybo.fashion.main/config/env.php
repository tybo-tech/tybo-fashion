<?php
/**
 * Minimal environment loader (no Composer dependency).
 *
 * Reads real environment variables first, then an optional .env file in the
 * API project root. Never commit .env - see .env.example.
 */
class Env
{
    private static $loaded = false;

    public static function load($file = null)
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        $file = $file ?: dirname(__DIR__) . '/.env';
        if (!is_file($file) || !is_readable($file)) {
            return;
        }

        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if ($value !== '' && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
                $value = substr($value, 1, -1);
            }
            if ($key === '' || getenv($key) !== false) {
                continue; // real environment wins
            }
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }

    public static function get($key, $default = null)
    {
        self::load();
        $value = getenv($key);
        if ($value !== false) {
            return $value;
        }
        return isset($_ENV[$key]) ? $_ENV[$key] : $default;
    }

    public static function bool($key, $default = false)
    {
        $value = self::get($key, null);
        if ($value === null) {
            return $default;
        }
        return in_array(strtolower((string) $value), array('1', 'true', 'yes', 'on'), true);
    }

    public static function int($key, $default = 0)
    {
        $value = self::get($key, null);
        return $value === null ? $default : (int) $value;
    }

    /** Comma-separated list -> trimmed array. */
    public static function list($key, $default = '')
    {
        $value = self::get($key, $default);
        return array_values(array_filter(array_map('trim', explode(',', (string) $value)), 'strlen'));
    }
}