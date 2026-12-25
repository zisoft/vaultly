<?php

declare(strict_types=1);

namespace Vaultly;

use DOMDocument;

/**
 * Fetches a page's <title> and meta description for the bookmark form.
 * Guarded against SSRF: only http(s), only public IPs, short timeout, size cap.
 */
final class MetadataFetcher
{
    /** @return array{title:?string, description:?string} */
    public static function fetch(string $url): array
    {
        $parts = parse_url($url);
        if (!in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
            return ['title' => null, 'description' => null];
        }
        // Refuse hosts that resolve to private/reserved addresses.
        foreach (gethostbynamel($parts['host']) ?: [] as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return ['title' => null, 'description' => null];
            }
        }
        $ctx = stream_context_create(['http' => [
            'timeout' => 5, 'max_redirects' => 5, 'follow_location' => 1,
            'header' => "User-Agent: Mozilla/5.0\r\nAccept: text/html\r\n",
        ]]);
        $fp = @fopen($url, 'rb', false, $ctx);
        if ($fp === false) {
            return ['title' => null, 'description' => null];
        }
        $html = stream_get_contents($fp, 524288); // first 512 KB only
        fclose($fp);
        if (!is_string($html) || $html === '') {
            return ['title' => null, 'description' => null];
        }
        $doc = new DOMDocument();
        @$doc->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $meta = static function (string $attr, string $value) use ($doc): ?string {
            foreach ($doc->getElementsByTagName('meta') as $el) {
                if ($el->getAttribute($attr) === $value && trim($el->getAttribute('content')) !== '') {
                    return trim($el->getAttribute('content'));
                }
            }
            return null;
        };
        $title = $meta('property', 'og:title') ?? ($doc->getElementsByTagName('title')->item(0)?->textContent ?? null);
        $description = $meta('property', 'og:description') ?? $meta('name', 'description');
        return [
            'title' => $title !== null ? mb_substr(trim($title), 0, 255) : null,
            'description' => $description !== null ? mb_substr(trim($description), 0, 1000) : null,
        ];
    }
}
