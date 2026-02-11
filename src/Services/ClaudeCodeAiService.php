<?php

namespace LaravelGitAi\Services;

use LaravelGitAi\Contracts\AiService;
use LaravelGitAi\Enums\CommitType;
use RuntimeException;

/**
 * AI service implementation using Claude Code CLI.
 *
 * Invokes the `claude` CLI installed on the user's machine, allowing usage
 * through an existing Claude subscription without requiring a separate API key.
 */
class ClaudeCodeAiService implements AiService
{
    /**
     * Generate a commit message from a git diff using Claude Code CLI.
     *
     * @return array{type: string, scope: string, description: string, body: string, is_breaking_change: bool}
     */
    public function generateCommitMessage(string $diff): array
    {
        $prompt = $this->buildCommitMessagePrompt($diff);
        $result = $this->runClaude($prompt);

        return $this->parseJsonResponse($result, [
            'type', 'scope', 'description', 'body', 'is_breaking_change',
        ]);
    }

    /**
     * Generate changelog sections from grouped commits using Claude Code CLI.
     *
     * @return array{sections: array<int, array{type: string, entries: array<string>}>}
     */
    public function generateChangelog(string $prompt): array
    {
        $fullPrompt = $this->buildChangelogPrompt($prompt);
        $result = $this->runClaude($fullPrompt);

        return $this->parseJsonResponse($result, ['sections']);
    }

    /**
     * Build the commit message prompt with instructions and JSON schema.
     */
    private function buildCommitMessagePrompt(string $diff): string
    {
        $language = config('git-ai.language', 'en');
        $bodyPreference = config('git-ai.commit.body', 'auto');
        $typesDescription = CommitType::toPromptDescription();
        $languageInstruction = $this->buildLanguageInstruction($language);
        $scopeInstruction = $this->buildScopeInstruction();
        $typesInstruction = $this->buildTypesInstruction();
        $bodyInstruction = $this->buildBodyInstruction($bodyPreference);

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

        You MUST respond with ONLY a valid JSON object (no markdown, no code fences, no extra text).
        Use this exact structure:
        {
            "type": "string",
            "scope": "string or empty string",
            "description": "string",
            "body": "string or empty string",
            "is_breaking_change": false
        }

        Analyze this git diff and generate a commit message:

        ```diff
        {$diff}
        ```
        PROMPT;
    }

    /**
     * Build the changelog prompt with instructions and JSON schema.
     */
    private function buildChangelogPrompt(string $commitsPrompt): string
    {
        $language = config('git-ai.language', 'en');

        $languageInstruction = $language === 'en'
            ? 'Write in English.'
            : "Write in the language identified by the code: {$language}. Keep technical terms in English.";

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

        You MUST respond with ONLY a valid JSON object (no markdown, no code fences, no extra text).
        Use this exact structure:
        {
            "sections": [
                {
                    "type": "feat",
                    "entries": ["Description of change 1", "Description of change 2"]
                }
            ]
        }

        {$commitsPrompt}
        PROMPT;
    }

    /**
     * Execute the Claude Code CLI with a prompt and return the response text.
     */
    private function runClaude(string $prompt): string
    {
        $this->ensureClaudeCliExists();

        $command = 'claude -p ' . escapeshellarg($prompt) . ' --output-format json --max-turns 1';

        $model = config('git-ai.model');
        if ($model) {
            $command .= ' --model ' . escapeshellarg($model);
        }

        $process = proc_open(
            $command,
            [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
        );

        if (! is_resource($process)) {
            throw new RuntimeException('Failed to start Claude Code CLI process.');
        }

        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            throw new RuntimeException(
                'Claude Code CLI failed (exit code ' . $exitCode . '): ' . trim($error ?: $output)
            );
        }

        $cliResponse = json_decode($output, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Failed to parse Claude Code CLI output: ' . json_last_error_msg());
        }

        if (! isset($cliResponse['result'])) {
            throw new RuntimeException('Unexpected Claude Code CLI response format: missing "result" field.');
        }

        return $cliResponse['result'];
    }

    /**
     * Parse the AI text response as JSON and validate required keys.
     */
    private function parseJsonResponse(string $text, array $requiredKeys): array
    {
        // Remove markdown code fences if present
        $text = preg_replace('/^```(?:json)?\s*\n?/m', '', $text);
        $text = preg_replace('/\n?```\s*$/m', '', $text);
        $text = trim($text);

        $data = json_decode($text, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException(
                'Failed to parse AI response as JSON: ' . json_last_error_msg() . "\nResponse: " . mb_substr($text, 0, 500)
            );
        }

        foreach ($requiredKeys as $key) {
            if (! array_key_exists($key, $data)) {
                throw new RuntimeException("AI response missing required key: \"{$key}\".");
            }
        }

        return $data;
    }

    /**
     * Ensure the Claude Code CLI binary is available on the system.
     */
    private function ensureClaudeCliExists(): void
    {
        $result = $this->findExecutable('claude');

        if (! $result) {
            throw new RuntimeException(
                'Claude Code CLI not found. Please install it first: https://docs.anthropic.com/en/docs/claude-code'
            );
        }
    }

    /**
     * Check if an executable exists in the system PATH.
     */
    private function findExecutable(string $name): bool
    {
        $command = PHP_OS_FAMILY === 'Windows' ? 'where' : 'which';

        $process = proc_open(
            "{$command} {$name}",
            [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
        );

        if (! is_resource($process)) {
            return false;
        }

        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return proc_close($process) === 0;
    }

    private function buildLanguageInstruction(string $language): string
    {
        if ($language === 'en') {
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

        $languageName = $languageNames[$language] ?? $language;

        return "8. Write the description and body in {$languageName}. The type and scope MUST remain in English.";
    }

    private function buildScopeInstruction(): string
    {
        $scopes = config('git-ai.scopes', []);

        if (empty($scopes)) {
            return '9. Choose an appropriate scope based on the files changed, or leave it empty if not applicable.';
        }

        $scopesList = implode(', ', $scopes);

        return "9. The scope MUST be one of: {$scopesList}. If none fits, leave the scope empty.";
    }

    private function buildTypesInstruction(): string
    {
        $types = config('git-ai.types', []);

        if (empty($types)) {
            return '';
        }

        $typesList = implode(', ', $types);

        return "10. Only use these commit types: {$typesList}.";
    }

    private function buildBodyInstruction(string $bodyPreference): string
    {
        if ($bodyPreference === 'always') {
            return '3. The `body` MUST always be provided. Explain WHAT changed and WHY (not HOW). Never leave it empty.';
        }

        return '3. The `body` SHOULD explain WHAT changed and WHY (not HOW). Leave empty if the description is self-explanatory.';
    }
}
