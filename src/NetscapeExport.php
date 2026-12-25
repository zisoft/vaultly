<?php

declare(strict_types=1);

namespace Vaultly;

final class NetscapeExport
{
    /** @param array<int, array<string,mixed>> $bookmarks rows from BookmarkRepository::listFor() */
    public static function render(array $bookmarks): string
    {
        $lines = [
            '<!DOCTYPE NETSCAPE-Bookmark-file-1>',
            '<!-- This is an automatically generated file. -->',
            '<META HTTP-EQUIV="Content-Type" CONTENT="text/html; charset=UTF-8">',
            '<TITLE>Bookmarks</TITLE>',
            '<H1>Bookmarks</H1>',
            '<DL><p>',
        ];
        foreach ($bookmarks as $b) {
            $title = $b['title'] !== '' ? $b['title'] : $b['url'];
            $line = '    <DT><A HREF="' . htmlspecialchars($b['url'], ENT_QUOTES)
                . '" ADD_DATE="' . (strtotime($b['created_at']) ?: 0) . '" TOREAD="' . ((int) $b['is_read'] ? 0 : 1) . '" PRIVATE="' . (!empty($b['shared']) ? '0' : '1') . '"';
            if ($b['tags'] !== []) {
                $line .= ' TAGS="' . htmlspecialchars(implode(',', $b['tags']), ENT_QUOTES) . '"';
            }
            $line .= '>' . htmlspecialchars($title) . '</A>';
            $lines[] = $line;
            if ($b['description'] !== null && $b['description'] !== '') {
                $lines[] = '    <DD>' . htmlspecialchars($b['description']);
            }
        }
        $lines[] = '</DL><p>';
        return implode("\n", $lines) . "\n";
    }
}
