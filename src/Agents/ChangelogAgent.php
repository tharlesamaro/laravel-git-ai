<?php

namespace LaravelGitAi\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * AI agent responsible for generating readable changelogs from a list of commits in Conventional Commits format.
 *
 * Receives commits grouped by type and returns summarized and readable descriptions for each group.
 */
class ChangelogAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    /**
     * Creates a new agent instance.
     *
     */
    public function __construct(
        private string $language = 'en',
    ) {}

    /**
     * Returns the instructions the agent should follow.
     *
     */
    public function instructions(): Stringable|string
    {
        $languageInstruction = $this->language === 'en'
            ? 'Write in English.'
            : "Write in the language identified by the code: {$this->language}. Keep technical terms in English.";

        return <<<PROMPT
        You are a changelog writer. You receive a list of git commits grouped by type and generate a clean, human-readable changelog.

        ## Rules:
        1. For each commit, write a concise, user-friendly description of what changed.
        2. Focus on the impact for the end user or developer, not implementation details.
        3. Remove redundant or duplicate entries.
        4. Keep each entry to a single line.
        5. Do NOT include commit hashes, author names, or dates in the entries.
        6. If a scope is present, keep it as a prefix in parentheses.
        7. {$languageInstruction}
        PROMPT;
    }

    /**
     * Defines the agent's structured output schema.
     *
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'sections' => $schema->array()
                ->items($schema->object()->properties([
                    'type' => $schema->string()
                        ->description('The commit type (feat, fix, docs, etc.)')
                        ->required(),
                    'entries' => $schema->array()
                        ->items($schema->string())
                        ->description('List of human-readable changelog entries for this type.')
                        ->required(),
                ]))
                ->description('Changelog sections grouped by commit type.')
                ->required(),
        ];
    }
}
