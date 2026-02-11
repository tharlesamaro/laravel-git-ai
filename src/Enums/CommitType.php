<?php

namespace LaravelGitAi\Enums;

/**
 * Commit types according to the Conventional Commits specification.
 *
 * Each case represents a valid commit type, with label and description
 * for use in message generation and validation.
 *
 * @see https://www.conventionalcommits.org/en/v1.0.0/
 */
enum CommitType: string
{
    case Feat = 'feat';
    case Fix = 'fix';
    case Docs = 'docs';
    case Style = 'style';
    case Refactor = 'refactor';
    case Perf = 'perf';
    case Test = 'test';
    case Build = 'build';
    case Ci = 'ci';
    case Chore = 'chore';
    case Revert = 'revert';

    /**
     * Returns the commit type description.
     *
     * @return string Type description
     */
    public function description(): string
    {
        return match ($this) {
            self::Feat => 'A new feature',
            self::Fix => 'A bug fix',
            self::Docs => 'Documentation only changes',
            self::Style => 'Changes that do not affect the meaning of the code (white-space, formatting, missing semi-colons, etc)',
            self::Refactor => 'A code change that neither fixes a bug nor adds a feature',
            self::Perf => 'A code change that improves performance',
            self::Test => 'Adding missing tests or correcting existing tests',
            self::Build => 'Changes that affect the build system or external dependencies',
            self::Ci => 'Changes to CI configuration files and scripts',
            self::Chore => 'Other changes that do not modify src or test files',
            self::Revert => 'Reverts a previous commit',
        };
    }

    /**
     * Returns the emoji associated with the commit type for use in the changelog.
     *
     * @return string Type emoji
     */
    public function emoji(): string
    {
        return match ($this) {
            self::Feat => '✨',
            self::Fix => '🐛',
            self::Docs => '📚',
            self::Style => '💎',
            self::Refactor => '♻️',
            self::Perf => '⚡',
            self::Test => '🧪',
            self::Build => '📦',
            self::Ci => '🔧',
            self::Chore => '🔨',
            self::Revert => '⏪',
        };
    }

    /**
     * Returns the human-readable label of the commit type for use in the changelog.
     *
     * @return string Type label
     */
    public function label(): string
    {
        return match ($this) {
            self::Feat => 'Features',
            self::Fix => 'Bug Fixes',
            self::Docs => 'Documentation',
            self::Style => 'Styles',
            self::Refactor => 'Code Refactoring',
            self::Perf => 'Performance Improvements',
            self::Test => 'Tests',
            self::Build => 'Build System',
            self::Ci => 'Continuous Integration',
            self::Chore => 'Chores',
            self::Revert => 'Reverts',
        };
    }

    /**
     * Returns all values as an array of strings.
     *
     * @return array<string> Array of values
     */
    public static function values(): array
    {
        return array_map(fn (self $type) => $type->value, self::cases());
    }

    /**
     * Returns a formatted string with all types and their descriptions.
     *
     * Useful for including in the AI agent prompt.
     *
     * @return string Formatted description
     */
    public static function toPromptDescription(): string
    {
        return collect(self::cases())
            ->map(fn (self $type) => "- {$type->value}: {$type->description()}")
            ->implode("\n");
    }
}
