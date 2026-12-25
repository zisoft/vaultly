<?php

declare(strict_types=1);

namespace Vaultly;

// Minimal .env loader (no dependencies). Keys are upper-case, values raw.
final class Config
{
    /** @return array<string,string> */
    public static function load(string $root): array
    {
        $config = [];
        $file = $root . '/.env';
        if (!is_file($file)) {
            return $config;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $config[trim($key)] = trim($value, " \t\"'");
        }
        return $config;
    }
}
