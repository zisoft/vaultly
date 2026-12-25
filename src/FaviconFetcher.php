<?php

declare(strict_types=1);

namespace Vaultly;

use DOMDocument;

/**
 * Downloads a site's favicon (/favicon.ico, else <link rel="icon">).
 * Same SSRF guards as MetadataFetcher: public IPs only, timeout, size cap.
 */
final class FaviconFetcher
{
    /** @return array{bytes:string, ext:string}|null */
    public static function fetch(string $host): ?array
    {
        $host = strtolower(trim($host));
        if ($host === '' || !self::isPublicHost($host)) {
            return null;
        }
        foreach (['https', 'http'] as $scheme) {
            $icon = self::download($scheme . '://' . $host . '/favicon.ico');
            if ($icon !== null && self::detectExt($icon) !== null) {
                return ['bytes' => $icon, 'ext' => self::detectExt($icon)];
            }
        }
        // Fall back to the icon declared in the page head.
        foreach (['https', 'http'] as $scheme) {
            $html = self::download($scheme . '://' . $host . '/', 524288);
            if ($html === null) {
                continue;
            }
            $href = self::declaredIcon($html, $scheme . '://' . $host);
            if ($href === null) {
                continue;
            }
            if (!str_starts_with($href, 'data:') && !self::isPublicHost((string) parse_url($href, PHP_URL_HOST))) {
                continue;
            }
            $icon = str_starts_with($href, 'data:') ? self::decodeDataUri($href) : self::download($href);
            if ($icon !== null && self::detectExt($icon) !== null) {
                return ['bytes' => $icon, 'ext' => self::detectExt($icon)];
            }
        }
        return null;
    }

    private static function isPublicHost(string $host): bool
    {
        foreach (gethostbynamel($host) ?: [] as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }
        return gethostbynamel($host) !== false;
    }

    private static function decodeDataUri(string $uri): ?string
    {
        if (!preg_match('#^data:image/[^;]+;base64,(.+)$#s', $uri, $m)) {
            return null;
        }
        $bytes = base64_decode($m[1], true);
        return is_string($bytes) && $bytes !== '' && strlen($bytes) <= 262144 ? $bytes : null;
    }

    private static function download(string $url, int $maxBytes = 262144): ?string
    {
        if (!in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return null;
        }
        $ctx = stream_context_create(['http' => [
            'timeout' => 5, 'max_redirects' => 3, 'follow_location' => 1,
            'header' => "User-Agent: Mozilla/5.0\r\nAccept: image/*\r\n",
        ]]);
        $fp = @fopen($url, 'rb', false, $ctx);
        if ($fp === false) {
            return null;
        }
        $data = stream_get_contents($fp, $maxBytes + 1);
        fclose($fp);
        return is_string($data) && $data !== '' && strlen($data) <= $maxBytes ? $data : null;
    }

    private static function declaredIcon(string $html, string $base): ?string
    {
        $doc = new DOMDocument();
        @$doc->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        foreach ($doc->getElementsByTagName('link') as $el) {
            $rel = strtolower($el->getAttribute('rel'));
            if ((str_contains($rel, 'icon') || str_contains($rel, 'apple-touch-icon')) && $el->getAttribute('href') !== '') {
                return self::resolve($el->getAttribute('href'), $base);
            }
        }
        return null;
    }

    private static function resolve(string $href, string $base): string
    {
        if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) {
            return $href;
        }
        $scheme = parse_url($base, PHP_URL_SCHEME);
        $host = parse_url($base, PHP_URL_HOST);
        return $scheme . '://' . $host . (str_starts_with($href, '/') ? $href : '/' . $href);
    }

    private static function detectExt(string $bytes): ?string
    {
        if (str_starts_with($bytes, "\x00\x00\x01\x00")) {
            return 'ico';
        }
        if (str_starts_with($bytes, "\x89PNG")) {
            return 'png';
        }
        if (str_starts_with($bytes, 'GIF8')) {
            return 'gif';
        }
        if (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') {
            return 'webp';
        }
        if (str_starts_with(ltrim($bytes), '<svg') || str_starts_with(ltrim($bytes), '<?xml')) {
            return 'svg';
        }
        return null;
    }
}
