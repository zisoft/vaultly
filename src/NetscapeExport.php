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
            $lines[] = '    <DT><A HREF="' . htmlspecialchars($b['url'], ENT_QUOTES)
                . '" ADD_DATE="' . (strtotime($b['created_at']) ?: 0) . '">'
                . htmlspecialchars($title) . '</A>';
        }
        $lines[] = '</DL><p>';
        return implode("\n", $lines) . "\n";
    }
}
