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
    /** True when a favicon file is already cached (miss markers do not count). */
    public static function has(int $userId, string $host): bool
    {
        $key = md5(strtolower(trim($host)));
        foreach (glob(self::dir($userId) . '/' . $key . '.*') ?: [] as $file) {
            if (!str_ends_with($file, '.miss')) {
                return true;
            }
        }
        return false;
    }

    /** Cache-only lookup: never fetch during render (that blocks the page). */
    public static function url(int $userId, string $host, string $mode): ?string
    {
        if ($mode === 'none') {
            return null;
        }
        $host = strtolower(trim($host));
        return $host === '' ? null : '/favicons/' . $userId . '/' . rawurlencode($host);
    }

    /** Fetch-and-cache on demand; returns the stored file path or null. */
    public static function ensure(int $userId, string $host): ?string
    {
        $key = md5(strtolower(trim($host)));
        $dir = self::dir($userId);
        foreach (glob($dir . '/' . $key . '.*') ?: [] as $file) {
            if (!str_ends_with($file, '.miss')) {
                return $file;
            }
        }
        $miss = $dir . '/' . $key . '.miss';
        if (file_exists($miss) && time() - (int) @filemtime($miss) < 7 * 86400) {
            return null;
        }
        // Multi-hop fetches can exceed the 30s request limit; allow up to 2 minutes.
        $previousLimit = ini_get('max_execution_time');
        set_time_limit(120);
        $result = FaviconFetcher::fetch($host);
        if ($previousLimit !== false && (int) $previousLimit > 0) {
            set_time_limit((int) $previousLimit);
        }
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
        return $dir . '/' . $file;
    }
}
