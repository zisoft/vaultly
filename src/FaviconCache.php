<?php

declare(strict_types=1);

namespace Vaultly;

/**
 * Per-user favicon cache under storage/favicons/{user_id}/{md5(host)}.{ext}.
 * Failed lookups are remembered with a .miss marker so they aren't retried.
 */
final class FaviconCache
{
    private static function dir(int $userId): string
    {
        return dirname(__DIR__) . '/storage/favicons/' . $userId;
    }

    /** Drop any cached favicon (and miss marker) so the next render refetches it. */
    public static function invalidate(int $userId, string $host): void
    {
        $key = md5(strtolower(trim($host)));
        foreach (glob(self::dir($userId) . '/' . $key . '.*') ?: [] as $file) {
            @unlink($file);
        }
    }

    /** Local web path for the host's favicon, fetching and caching on first use. */
    public static function url(int $userId, string $host, bool $enabled): ?string
    {
        if (!$enabled) {
            return null;
        }
        $host = strtolower(trim($host));
        if ($host === '') {
            return null;
        }
        $key = md5($host);
        $dir = self::dir($userId);
        foreach (glob($dir . '/' . $key . '.*') ?: [] as $file) {
            return '/favicons/' . $userId . '/' . basename($file);
        }
        $miss = $dir . '/' . $key . '.miss';
        if (file_exists($miss) && time() - (int) @filemtime($miss) < 7 * 86400) {
            return null;
        }
        $result = FaviconFetcher::fetch($host);
        if ($result === null) {
            @mkdir($dir, 0775, true);
            @file_put_contents($miss, '');
            return null;
        }
        @mkdir($dir, 0775, true);
        $file = $key . '.' . $result['ext'];
        if (@file_put_contents($dir . '/' . $file, $result['bytes']) === false) {
            return null;
        }
        return '/favicons/' . $userId . '/' . $file;
    }
}
