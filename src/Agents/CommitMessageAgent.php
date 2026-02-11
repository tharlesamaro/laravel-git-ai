<?php

namespace LaravelGitAi\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use LaravelGitAi\Enums\CommitType;
use Stringable;

/**
 * AI agent responsible for generating commit messages following the Conventional Commits specification.
 *
 * Receives the diff of staged changes and returns a structured object with type, scope, description, body and breaking change indication.
 */
class CommitMessageAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    /**
     * Creates a new agent instance.
     *
     */
    public function __construct(
        private string $language = 'en',
        private array $allowedScopes = [],
        private array $allowedTypes = [],
        private string $bodyPreference = 'auto',
    ) {}

    /**
     * Returns the instructions the agent should follow.
     *
     */
    public function instructions(): Stringable|string
    {
        $typesDescription = CommitType::toPromptDescription();
        $languageInstruction = $this->buildLanguageInstruction();
        $scopeInstruction = $this->buildScopeInstruction();
        $typesInstruction = $this->buildTypesInstruction();
        $bodyInstruction = $this->buildBodyInstruction();

        return <<<PROMPT
        You are a Git commit message expert that strictly follows the Conventional Commits specification (v1.0.0).

        Your task is to analyze a git diff and generate a precise, descriptive commit message.

        ## Conventional Commits Format
        ```
        <type>[optional scope]: <description>

        [optional body]

        [optional footer(s)]
        ```

        ## Available commit types:
        {$typesDescription}

        ## Rules:
        1. The `type` MUST be one of the types listed above.
        2. The `description` MUST be a short summary of the code changes (imperative mood, lowercase, no period at the end).
        {$bodyInstruction}
        4. Set `is_breaking_change` to true ONLY if the changes break backward compatibility.
        5. Analyze the diff carefully to determine the most accurate type.
        6. If multiple changes are present, focus on the primary change for the type.
        7. Keep the description under 72 characters.
        {$scopeInstruction}
        {$typesInstruction}
        {$languageInstruction}
        PROMPT;
    }

    /**
     * Defines the agent's structured output schema.
     *
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()
                ->description('The commit type (feat, fix, docs, style, refactor, perf, test, build, ci, chore, revert)')
                ->required(),
            'scope' => $schema->string()
                ->description('The scope of the change (e.g., auth, api, ui). Empty string if not applicable.'),
            'description' => $schema->string()
                ->description('A short description of the change in imperative mood, lowercase, no period at the end. Max 72 characters.')
                ->required(),
            'body' => $schema->string()
                ->description('A longer description explaining what changed and why. Empty string if the description is self-explanatory.'),
            'is_breaking_change' => $schema->boolean()
                ->description('Whether this commit introduces a breaking change.')
                ->required(),
        ];
    }

    /**
     * Builds the language instruction for the prompt.
     *
     */
    private function buildLanguageInstruction(): string
    {
        if ($this->language === 'en') {
            return '8. Write the description and body in English.';
        }

        $languageNames = [
            'pt-BR' => 'Brazilian Portuguese',
            'es' => 'Spanish',
            'fr' => 'French',
            'de' => 'German',
            'it' => 'Italian',
            'ja' => 'Japanese',
            'ko' => 'Korean',
            'zh' => 'Chinese',
        ];

        $languageName = $languageNames[$this->language] ?? $this->language;

        return "8. Write the description and body in {$languageName}. The type and scope MUST remain in English.";
    }

    /**
     * Builds the allowed scopes instruction for the prompt.
     *
     */
    private function buildScopeInstruction(): string
    {
        if (empty($this->allowedScopes)) {
            return '9. Choose an appropriate scope based on the files changed, or leave it empty if not applicable.';
        }

        $scopes = implode(', ', $this->allowedScopes);

        return "9. The scope MUST be one of: {$scopes}. If none fits, leave the scope empty.";
    }

    /**
     * Builds the body instruction for the prompt based on body preference.
     *
     */
    private function buildBodyInstruction(): string
    {
        if ($this->bodyPreference === 'always') {
            return '3. The `body` MUST always be provided. Explain WHAT changed and WHY (not HOW). Never leave it empty.';
        }

        return '3. The `body` SHOULD explain WHAT changed and WHY (not HOW). Leave empty if the description is self-explanatory.';
    }

    /**
     * Builds the allowed types instruction for the prompt.
     *
     */
    private function buildTypesInstruction(): string
    {
        if (empty($this->allowedTypes)) {
            return '';
        }

        $types = implode(', ', $this->allowedTypes);

        return "10. Only use these commit types: {$types}.";
    }
}
