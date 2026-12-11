<?php

namespace Console\App\Service\Xray;

final class Test
{
    public const STATUS_AUTOMATED = '[Test] Automated';

    public function __construct(
        public readonly string $key,
        public readonly string $summary,
        public readonly string $status,
        public readonly ?string $githubPath,
    ) {
    }

    /**
     * Builds a test from the Jira fields Xray returns, keyed by field id.
     *
     * @param array<string, mixed> $fields
     */
    public static function fromJiraFields(array $fields, string $githubPathField): self
    {
        $status = $fields['status'] ?? '';
        $githubPath = $fields[$githubPathField] ?? null;

        return new self(
            (string) ($fields['key'] ?? ''),
            (string) ($fields['summary'] ?? ''),
            (string) (is_array($status) ? ($status['name'] ?? '') : $status),
            is_string($githubPath) && '' !== trim($githubPath) ? trim($githubPath) : null,
        );
    }

    public function isAutomated(): bool
    {
        return self::STATUS_AUTOMATED === $this->status;
    }
}
