<?php

declare(strict_types=1);

namespace Vaultly;

use DOMDocument;
use DOMElement;
use DOMNode;
use PDO;

/**
 * Import/export of browser bookmarks in Netscape bookmark-file format
 * (the format Chrome/Firefox export). Folders become tags; ADD_DATE
 * is preserved as the bookmark's created_at.
 */
final class NetscapeImport
{
    /** @return array<int, array{url:string, title:string, date:int|null, folders:string[]}> */
    public static function parse(string $html): array
    {
        $doc = new DOMDocument();
        // No network access, no entity expansion: plain text parsing only.
        $doc->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $root = $doc->getElementsByTagName('dl')->item(0);
        if (!$root instanceof DOMElement) {
            return [];
        }
        $entries = [];
        self::parseDl($root, [], $entries);
        return $entries;
    }

    /** @return array{imported:int, skipped:int} */
    public static function import(PDO $pdo, int $userId, array $entries): array
    {
        $imported = 0;
        $skipped = 0;
        foreach ($entries as $entry) {
            [$data, $error] = BookmarkRepository::validate([
                'url' => $entry['url'],
                'title' => $entry['title'],
                'tags' => implode(', ', $entry['folders']),
            ]);
            if ($error !== null || BookmarkRepository::findByUrl($pdo, $userId, $data['url']) !== null) {
                $skipped++;
                continue;
            }
            BookmarkRepository::create($pdo, $userId, $data, $entry['date']);
            $imported++;
        }
        return ['imported' => $imported, 'skipped' => $skipped];
    }

    /** @param array<int, array{url:string, title:string, date:int|null, folders:string[]}> $entries */
    private static function parseDl(DOMElement $dl, array $folders, array &$entries): void
    {
        $pendingFolder = null;
        foreach ($dl->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            if ($child->nodeName === 'dt') {
                $link = self::firstChildElement($child, 'a');
                $heading = self::firstChildElement($child, 'h3');
                if ($link !== null) {
                    $entries[] = [
                        'url' => $link->getAttribute('href'), // DOM lowercases attribute names
                        'title' => trim($link->textContent),
                        'date' => self::epoch($link->getAttribute('add_date')),
                        'folders' => $folders,
                    ];
                    $pendingFolder = null;
                } elseif ($heading !== null) {
                    // Chrome nests the folder's DL inside the DT; Firefox puts
                    // it as the next sibling. Handle both.
                    $nested = self::firstChildElement($child, 'dl');
                    if ($nested !== null) {
                        self::parseDl($nested, [...$folders, trim($heading->textContent)], $entries);
                        $pendingFolder = null;
                    } else {
                        $pendingFolder = trim($heading->textContent);
                    }
                }
            } elseif ($child->nodeName === 'dl') {
                self::parseDl($child, $pendingFolder !== null ? [...$folders, $pendingFolder] : $folders, $entries);
                $pendingFolder = null;
            }
        }
    }

    private static function firstChildElement(DOMNode $node, string $name): ?DOMElement
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && $child->nodeName === $name) {
                return $child;
            }
        }
        return null;
    }

    private static function epoch(string $value): ?int
    {
        return ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }
}
