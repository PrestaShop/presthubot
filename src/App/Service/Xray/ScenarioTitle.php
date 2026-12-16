<?php

namespace Console\App\Service\Xray;

final class ScenarioTitle
{
    /** A single-quoted string literal, its content in the first group. */
    private const STRING = "'((?:[^'\\\\\\n]|\\\\.)*)'";

    /**
     * The title of a UI scenario: the text of its first describe, also when the whole scenario is skipped, written on
     * several lines or split into concatenated strings, unescaped as the test runner shows it. Null when the file has
     * no describe with a string title.
     */
    public static function fromFile(string $content): ?string
    {
        if (!preg_match('#\bdescribe(?:\.skip|\.only)?\(\s*(' . self::STRING . '(?:\s*\+\s*' . self::STRING . ')*)\s*,#', $content, $matches)) {
            return null;
        }
        preg_match_all('#' . self::STRING . '#', $matches[1], $parts);

        return strtr(implode('', $parts[1]), ["\\'" => "'", '\\"' => '"', '\\\\' => '\\']);
    }
}
