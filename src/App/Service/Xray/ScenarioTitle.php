<?php

namespace Console\App\Service\Xray;

final class ScenarioTitle
{
    /**
     * The title of a UI scenario: the text of its first describe, also when the whole scenario is skipped, unescaped
     * as the test runner shows it. Null when the file has no describe in this form.
     */
    public static function fromFile(string $content): ?string
    {
        if (!preg_match("#describe(?:\.skip|\.only)?\('(.+)', async \(\) => {#m", $content, $matches)) {
            return null;
        }

        return strtr($matches[1], ["\\'" => "'", '\\\\' => '\\']);
    }
}
