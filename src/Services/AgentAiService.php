<?php

namespace LaravelGitAi\Services;

use LaravelGitAi\Agents\ChangelogAgent;
use LaravelGitAi\Agents\CommitMessageAgent;
use LaravelGitAi\Contracts\AiService;

/**
 * AI service implementation using Laravel AI SDK agents.
 *
 * Uses the Anthropic/OpenAI APIs through the Laravel AI SDK to generate commit messages and changelogs.
 */
class AgentAiService implements AiService
{
    /**
     * Generate a commit message from a git diff using the CommitMessageAgent.
     *
     * @return array{type: string, scope: string, description: string, body: string, is_breaking_change: bool}
     */
    public function generateCommitMessage(string $diff): array
    {
        $agent = new CommitMessageAgent(
            language: config('git-ai.language', 'en'),
            allowedScopes: config('git-ai.scopes', []),
            allowedTypes: config('git-ai.types', []),
            bodyPreference: config('git-ai.commit.body', 'auto'),
        );

        $response = $agent->prompt(
            "Analyze this git diff and generate a commit message:\n\n```diff\n{$diff}\n```",
            provider: config('git-ai.provider', 'anthropic'),
            model: config('git-ai.model'),
        );

        return $response->toArray();
    }

    /**
     * Generate changelog sections from grouped commits using the ChangelogAgent.
     *
     * @return array{sections: array<int, array{type: string, entries: array<string>}>}
     */
    public function generateChangelog(string $prompt): array
    {
        $agent = new ChangelogAgent(
            language: config('git-ai.language', 'en'),
        );

        $response = $agent->prompt(
            $prompt,
            provider: config('git-ai.provider', 'anthropic'),
            model: config('git-ai.model'),
        );

        return $response->toArray();
    }
}
