<?php

namespace LaravelGitAi\Commands;

use Illuminate\Console\Command;
use LaravelGitAi\Contracts\AiService;
use LaravelGitAi\Services\GitService;
use LaravelGitAi\Support\CommitTemplate;

use function Laravel\Prompts\info;
use function Laravel\Prompts\error;
use function Laravel\Prompts\note;
use function Laravel\Prompts\select;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\text;
use function Laravel\Prompts\warning;

/**
 * Artisan command to generate and apply commit messages using AI, following the Conventional Commits specification.
 *
 * Reads the diff of staged changes, sends to the AI agent, and allows the user to accept, edit, regenerate or reject the message.
 */
class CommitCommand extends Command
{
    protected $signature = 'git:commit
                            {--a|all : Stage all changes before committing}
                            {--template= : Use a named commit template (e.g. minimal, detailed)}
                            {--no-body : Strip body from the commit message}
                            {--footer=* : Add custom footer line(s)}';

    protected $description = 'Generate an AI-powered commit message following Conventional Commits';

    private CommitTemplate $template;

    /**
     * Executes the command.
     *
     */
    public function handle(GitService $gitService, AiService $aiService): int
    {
        if (! $gitService->isGitRepository()) {
            error('This directory is not a Git repository.');

            return self::FAILURE;
        }

        try {
            $this->template = $this->resolveTemplate();
        } catch (\InvalidArgumentException $e) {
            error($e->getMessage());

            return self::FAILURE;
        }

        // Override body preference in config so AI services pick it up
        if ($this->template->body === 'always') {
            config(['git-ai.commit.body' => 'always']);
        }

        if ($this->option('all')) {
            $this->stageAllChanges($gitService);
        }

        if (! $gitService->hasStagedChanges()) {
            warning('No staged changes found. Use `git add` to stage your changes first, or run with --all flag.');

            return self::FAILURE;
        }

        $diff = $this->prepareDiff($gitService);
        $stat = $gitService->getStagedStat();

        note("Staged changes:\n{$stat}");

        $commitMessage = $this->generateCommitMessage($aiService, $diff);

        if ($commitMessage === null) {
            return self::FAILURE;
        }

        return $this->handleUserChoice($gitService, $aiService, $commitMessage, $diff);
    }

    /**
     * Prepares the diff for sending to AI, truncating if necessary.
     *
     */
    private function prepareDiff(GitService $gitService): string
    {
        $diff = $gitService->getStagedDiff();
        $maxSize = config('git-ai.max_diff_size', 15000);

        if (mb_strlen($diff) <= $maxSize) {
            return $diff;
        }

        warning('Diff is too large. Truncating to fit the AI context window.');

        return mb_substr($diff, 0, $maxSize)."\n\n[... diff truncated ...]";
    }

    /**
     * Generates the commit message using the AI service.
     *
     */
    private function generateCommitMessage(AiService $aiService, string $diff): ?string
    {
        try {
            $response = spin(
                callback: fn () => $aiService->generateCommitMessage($diff),
                message: 'Generating commit message...',
            );

            return $this->formatCommitMessage($response);
        } catch (\Throwable $e) {
            error("Failed to generate commit message: {$e->getMessage()}");

            return null;
        }
    }

    /**
     * Formats the agent's structured response into Conventional Commits format.
     *
     */
    private function formatCommitMessage(mixed $response): string
    {
        $type = $response['type'];
        $scope = $response['scope'] ?? '';
        $description = $response['description'];
        $body = $response['body'] ?? '';
        $isBreakingChange = $response['is_breaking_change'] ?? false;

        // Validate type against allowed types
        $allowedTypes = config('git-ai.types', []);
        if (! empty($allowedTypes) && ! in_array($type, $allowedTypes)) {
            $type = $allowedTypes[0];
        }

        // Validate scope against allowed scopes
        $allowedScopes = config('git-ai.scopes', []);
        if (! empty($allowedScopes) && $scope !== '' && ! in_array($scope, $allowedScopes)) {
            $scope = '';
        }

        // Strip body if template says never
        if ($this->template->body === 'never') {
            $body = '';
        }

        // Build the first line: type(scope)!: description
        $firstLine = $type;

        if ($scope !== '') {
            $firstLine .= "({$scope})";
        }

        if ($isBreakingChange) {
            $firstLine .= '!';
        }

        $firstLine .= ": {$description}";

        // Build the full message
        $message = $firstLine;

        if ($body !== '') {
            $message .= "\n\n{$body}";
        }

        // Build footers
        $footers = [];

        if ($isBreakingChange && $this->template->breakingChangeFooter) {
            $footers[] = "BREAKING CHANGE: {$description}";
        }

        if ($this->template->coAuthoredBy) {
            $provider = config('git-ai.provider', 'anthropic');
            $model = config('git-ai.model', $provider === 'openai' ? 'GPT' : 'Claude');
            $footers[] = "Co-Authored-By: {$model} <noreply@{$provider}.com>";
        }

        foreach ($this->template->footerLines as $line) {
            $footers[] = $line;
        }

        if (! empty($footers)) {
            $message .= "\n\n" . implode("\n", $footers);
        }

        return $message;
    }

    /**
     * Presents the message to the user and processes the choice.
     *
     */
    private function handleUserChoice(GitService $gitService, AiService $aiService, string $commitMessage, string $diff): int
    {
        while (true) {
            $this->newLine();
            info('Generated commit message:');
            $this->line("  <fg=green>{$commitMessage}</>");
            $this->newLine();

            $choice = select(
                label: 'What would you like to do?',
                options: [
                    'accept' => '✅ Accept and commit',
                    'edit' => '✏️  Edit the message',
                    'regenerate' => '🔄 Generate a new suggestion',
                    'reject' => '❌ Cancel',
                ],
            );

            switch ($choice) {
                case 'accept':
                    return $this->executeCommit($gitService, $commitMessage);

                case 'edit':
                    $commitMessage = $this->editMessage($commitMessage);
                    break;

                case 'regenerate':
                    $newMessage = $this->generateCommitMessage($aiService, $diff);

                    if ($newMessage === null) {
                        return self::FAILURE;
                    }

                    $commitMessage = $newMessage;
                    break;

                case 'reject':
                    warning('Commit cancelled.');

                    return self::SUCCESS;
            }
        }
    }

    /**
     * Allows the user to edit the commit message.
     *
     */
    private function editMessage(string $currentMessage): string
    {
        $lines = explode("\n", $currentMessage);
        $firstLine = $lines[0];
        $body = count($lines) > 2 ? implode("\n", array_slice($lines, 2)) : '';

        $editedFirstLine = text(
            label: 'Edit the commit title:',
            default: $firstLine,
            required: true,
        );

        $editedBody = text(
            label: 'Edit the commit body (leave empty to remove):',
            default: $body,
        );

        $message = $editedFirstLine;

        if ($editedBody !== '') {
            $message .= "\n\n{$editedBody}";
        }

        return $message;
    }

    /**
     * Executes the commit with the final message.
     *
     */
    private function executeCommit(GitService $gitService, string $commitMessage): int
    {
        try {
            $gitService->commit($commitMessage);
            info('✅ Commit created successfully!');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            error("Failed to create commit: {$e->getMessage()}");

            return self::FAILURE;
        }
    }

    /**
     * Adds all changes to the stage.
     *
     * @return void
     */
    private function stageAllChanges(GitService $gitService): void
    {
        $gitService->addAll();
    }

    /**
     * Resolves the commit template from flags and configuration.
     *
     */
    private function resolveTemplate(): CommitTemplate
    {
        $templateName = $this->option('template')
            ?: config('git-ai.templates.default');

        $template = CommitTemplate::resolve($templateName);

        $bodyOverride = $this->option('no-body') ? 'never' : null;
        $footerOverride = $this->option('footer') ?: null;

        if ($bodyOverride !== null || ! empty($footerOverride)) {
            $template = $template->withOverrides(
                body: $bodyOverride,
                extraFooterLines: $footerOverride,
            );
        }

        return $template;
    }
}
