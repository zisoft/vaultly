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
            foreach (self::declaredIcons($html, $scheme . '://' . $host) as $href) {
                if (!str_starts_with($href, 'data:') && !self::isPublicHost((string) parse_url($href, PHP_URL_HOST))) {
                    continue;
                }
                $icon = str_starts_with($href, 'data:') ? self::decodeDataUri($href) : self::download($href);
                if ($icon !== null && self::detectExt($icon) !== null) {
                    return ['bytes' => $icon, 'ext' => self::detectExt($icon)];
                }
            }
        }
        return null;
    }

    private static function isPublicHost(string $host): bool
    {
        return SafeHttp::isPublicHost($host);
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
        return SafeHttp::get($url, $maxBytes, 'image/*');
    }

    /** @return string[] declared icon URLs, raster formats first (SVG is rejected) */
    private static function declaredIcons(string $html, string $base): array
    {
        $doc = new DOMDocument();
        @$doc->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $raster = [];
        foreach ($doc->getElementsByTagName('link') as $el) {
            $rel = strtolower($el->getAttribute('rel'));
            $href = $el->getAttribute('href');
            if (!((str_contains($rel, 'icon') || str_contains($rel, 'apple-touch-icon'))) || $href === '') {
                continue;
            }
            // SVG icons are deliberately rejected (see detectExt()), so
            // only raster candidates are worth downloading.
            $type = strtolower($el->getAttribute('type'));
            if (str_contains($type, 'svg')) {
                continue;
            }
            $url = self::resolve($href, $base);
            if ($url === null || str_ends_with(strtolower(parse_url($url, PHP_URL_PATH) ?? ''), '.svg')) {
                continue;
            }
            $raster[] = $url;
        }
        return $raster;
    }

    private static function resolve(string $href, string $base): string
    {
        if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) {
            return $href;
        }
        $scheme = parse_url($base, PHP_URL_SCHEME);
        if (str_starts_with($href, '//')) {
            return $scheme . ':' . $href; // protocol-relative: keep the icon's own host
        }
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
        if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
            return 'jpg';
        }
        // SVG favicons are deliberately rejected: script in an SVG can run
        // when opened directly, and raster formats cover the common cases.
        return null;
    }
}
