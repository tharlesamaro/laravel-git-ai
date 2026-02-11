<?php

namespace LaravelGitAi\Support;

use InvalidArgumentException;

/**
 * Value object that resolves and holds commit template settings.
 *
 * Templates bundle body + footer preferences into named presets.
 * Resolution: command flag > config default > raw commit config.
 */
class CommitTemplate
{
    public readonly string $body;

    public readonly bool $breakingChangeFooter;

    public readonly bool $coAuthoredBy;

    public readonly array $footerLines;

    public function __construct(
        string $body = 'auto',
        bool $breakingChangeFooter = true,
        bool $coAuthoredBy = false,
        array $footerLines = [],
    ) {
        if (! in_array($body, ['auto', 'always', 'never'], true)) {
            throw new InvalidArgumentException(
                "Invalid body preference: '{$body}'. Must be 'auto', 'always', or 'never'."
            );
        }

        $this->body = $body;
        $this->breakingChangeFooter = $breakingChangeFooter;
        $this->coAuthoredBy = $coAuthoredBy;
        $this->footerLines = $footerLines;
    }

    /**
     * Resolve a CommitTemplate from the given template name.
     * Built-in templates 'minimal' and 'detailed' are always available.
     */
    public static function resolve(?string $templateName = null): self
    {
        $templateName ??= config('git-ai.templates.default');

        if ($templateName === null) {
            return self::fromCommitConfig();
        }

        $builtIn = self::builtInTemplates();

        if (isset($builtIn[$templateName])) {
            return $builtIn[$templateName];
        }

        $presets = config('git-ai.templates.presets', []);

        if (isset($presets[$templateName])) {
            return self::fromArray($presets[$templateName]);
        }

        $available = array_merge(array_keys($builtIn), array_keys($presets));

        throw new InvalidArgumentException(
            "Unknown commit template: '{$templateName}'. Available: " . implode(', ', $available)
        );
    }

    /**
     * Build from the commit config section (no template).
     */
    public static function fromCommitConfig(): self
    {
        return new self(
            body: config('git-ai.commit.body', 'auto'),
            breakingChangeFooter: config('git-ai.commit.footer.breaking_change', true),
            coAuthoredBy: config('git-ai.commit.footer.co_authored_by', false),
            footerLines: config('git-ai.commit.footer.lines', []),
        );
    }

    /**
     * Build from an array (template preset definition).
     */
    public static function fromArray(array $data): self
    {
        return new self(
            body: $data['body'] ?? 'auto',
            breakingChangeFooter: $data['footer']['breaking_change'] ?? true,
            coAuthoredBy: $data['footer']['co_authored_by'] ?? false,
            footerLines: $data['footer']['lines'] ?? [],
        );
    }

    /**
     * Return a new instance with overrides applied.
     */
    public function withOverrides(?string $body = null, ?array $extraFooterLines = null): self
    {
        return new self(
            body: $body ?? $this->body,
            breakingChangeFooter: $this->breakingChangeFooter,
            coAuthoredBy: $this->coAuthoredBy,
            footerLines: array_merge($this->footerLines, $extraFooterLines ?? []),
        );
    }

    /**
     * Built-in template definitions.
     *
     * @return array<string, self>
     */
    private static function builtInTemplates(): array
    {
        return [
            'minimal' => new self(
                body: 'never',
                breakingChangeFooter: false,
                coAuthoredBy: false,
                footerLines: [],
            ),
            'detailed' => new self(
                body: 'always',
                breakingChangeFooter: true,
                coAuthoredBy: false,
                footerLines: [],
            ),
        ];
    }
}
