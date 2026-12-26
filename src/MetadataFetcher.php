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
        $html = SafeHttp::get($url, 524288, 'text/html'); // first 512 KB only
        if ($html === null) {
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
