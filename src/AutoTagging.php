<?php

declare(strict_types=1);

namespace Vaultly;

/**
 * Auto-tagging rules: one per line, "pattern tag1 tag2 …".
 * A rule fires when its pattern is a case-insensitive substring of the URL.
 */
final class AutoTagging
{
    /** @return array<int, array{pattern:string, tags:string[]}> */
    public static function parse(string $raw): array
    {
        $rules = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            $tokens = preg_split('/\s+/', trim($line)) ?: [];
            if (count($tokens) < 2) {
                continue;
            }
            $tags = array_slice($tokens, 1);
            $valid = [];
            foreach ($tags as $tag) {
                if (strlen($tag) <= 100 && !preg_match('/[\x00-\x1F|]/', $tag)) {
                    $valid[] = $tag;
                }
            }
            if ($valid !== []) {
                $rules[] = ['pattern' => $tokens[0], 'tags' => $valid];
            }
        }
        return $rules;
    }

    /**
     * @param array<int, array{pattern:string, tags:string[]}> $rules
     * @param string[] $existing
     * @return string[] existing tags plus any rule-matched tags (deduped, max 20)
     */
    public static function apply(array $rules, string $url, array $existing): array
    {
        $seen = [];
        foreach ($existing as $tag) {
            $seen[strtolower($tag)] = $tag;
        }
        foreach ($rules as $rule) {
            if (!str_contains(strtolower($url), strtolower($rule['pattern']))) {
                continue;
            }
            foreach ($rule['tags'] as $tag) {
                $seen[strtolower($tag)] ??= $tag;
            }
        }
        return array_slice(array_values($seen), 0, 20);
    }
}
