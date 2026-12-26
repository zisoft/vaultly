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
    /** @return array<int, array{url:string, title:string, description:?string, date:int|null, folders:string[], tags:string[], is_read:bool}> */
    public static function parse(string $html): array
    {
        $doc = new DOMDocument();
        // No network access, no entity expansion: plain text parsing only.
        $doc->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $entries = [];
        self::walk($doc, $entries);
        return $entries;
    }

    /** @return array{imported:int, skipped:int} */
    public static function import(PDO $pdo, int $userId, array $entries, array $autoTagRules = [], bool $sharePublic = false): array
    {
        $imported = 0;
        $skipped = 0;
        foreach ($entries as $entry) {
            try {
            [$data, $error] = BookmarkRepository::validate([
                'url' => $entry['url'],
                'title' => mb_substr($entry['title'], 0, 255), // imports truncate instead of failing
                'description' => $entry['description'],
                'is_read' => $entry['is_read'],
                'tags' => array_values(array_unique([...$entry['tags'], ...$entry['folders']])),
            ]);
            if ($error !== null || BookmarkRepository::findByUrl($pdo, $userId, $data['url']) !== null) {
                $skipped++;
                continue;
            }
            $id = BookmarkRepository::create($pdo, $userId, $data, $entry['date'], $autoTagRules);
            $imported++;
            if ($sharePublic && ($entry['is_public'] ?? false)) {
                try {
                    ShareRepository::create($pdo, $id);
                } catch (Throwable) {
                    // Saved but not shared: still imported, just no link.
                }
            }
            } catch (Throwable) {
                // One bad entry must not abort the rest of the import.
                $skipped++;
            }
        }
        return ['imported' => $imported, 'skipped' => $skipped];
    }

    /** Depth-first, document-order walk: collects every <A> wherever libxml nested it. */
    private static function walk(DOMNode $node, array &$entries): void
    {
        foreach ($node->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            if ($child->nodeName === 'a' && $child->getAttribute('href') !== '') {
                $entries[] = [
                    'url' => $child->getAttribute('href'),
                    'title' => trim($child->textContent),
                    'description' => null,
                    'date' => self::epoch($child->getAttribute('add_date')),
                    'folders' => self::ancestorFolders($child),
                    // Linkding writes TOREAD: 1 = to-read (unread), 0 = read; absent = unread (default).
                    'is_read' => $child->getAttribute('toread') === '0',
                    'is_public' => $child->hasAttribute('private') && $child->getAttribute('private') === '0',
                    'tags' => array_values(array_filter(array_map('trim', explode(',', $child->getAttribute('tags'))))),
                ];
            } elseif ($child->nodeName === 'dd' && $entries !== []) {
                // <DD> follows its <DT> in document order: the description of the last link.
                $entries[array_key_last($entries)]['description'] = trim($child->textContent);
            }
            self::walk($child, $entries);
        }
    }

    /** @return string[] folder names from ancestor DT>H3 elements, outermost first */
    private static function ancestorFolders(DOMElement $link): array
    {
        $folders = [];
        for ($node = $link->parentNode; $node instanceof DOMElement; $node = $node->parentNode) {
            if ($node->nodeName !== 'dt') {
                continue;
            }
            foreach ($node->childNodes as $child) {
                if ($child instanceof DOMElement && $child->nodeName === 'h3') {
                    array_unshift($folders, trim($child->textContent));
                }
            }
        }
        return $folders;
    }

    private static function epoch(string $value): ?int
    {
        return ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }
}
