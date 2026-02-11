<?php

namespace LaravelGitAi\Contracts;

/**
 * Contract for AI service implementations.
 *
 * Defines the operations that any AI provider (API-based or CLI-based) must support.
 */
interface AiService
{
    /**
     * Generate a commit message from a git diff.
     *
     * @return array{type: string, scope: string, description: string, body: string, is_breaking_change: bool}
     */
    public function generateCommitMessage(string $diff): array;

    /**
     * Generate changelog sections from grouped commits.
     *
     * @return array{sections: array<int, array{type: string, entries: array<string>}>}
     */
    public function generateChangelog(string $prompt): array;
}
