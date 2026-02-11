<?php

namespace LaravelGitAi\Commands;

use Illuminate\Console\Command;
use LaravelGitAi\Agents\CommitMessageAgent;
use LaravelGitAi\Enums\CommitType;
use LaravelGitAi\Services\GitService;

use function Laravel\Prompts\confirm;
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
                            {--a|all : Stage all changes before committing}';

    protected $description = 'Generate an AI-powered commit message following Conventional Commits';

    /**
     * Executes the command.
     *
     */
    public function handle(GitService $gitService): int
    {
        if (! $gitService->isGitRepository()) {
            error('This directory is not a Git repository.');

            return self::FAILURE;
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

        $commitMessage = $this->generateCommitMessage($diff);

        if ($commitMessage === null) {
            return self::FAILURE;
        }

        return $this->handleUserChoice($gitService, $commitMessage, $diff);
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
     * Generates the commit message using the AI agent.
     *
     */
    private function generateCommitMessage(string $diff): ?string
    {
        $agent = new CommitMessageAgent(
            language: config('git-ai.language', 'en'),
            allowedScopes: config('git-ai.scopes', []),
            allowedTypes: config('git-ai.types', []),
        );

        try {
            $response = spin(
                callback: fn () => $agent->prompt("Analyze this git diff and generate a commit message:\n\n```diff\n{$diff}\n```"),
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

        // Valida o tipo contra os tipos permitidos
        $allowedTypes = config('git-ai.types', []);
        if (! empty($allowedTypes) && ! in_array($type, $allowedTypes)) {
            $type = $allowedTypes[0];
        }

        // Valida o escopo contra os escopos permitidos
        $allowedScopes = config('git-ai.scopes', []);
        if (! empty($allowedScopes) && $scope !== '' && ! in_array($scope, $allowedScopes)) {
            $scope = '';
        }

        // Monta a primeira linha: type(scope)!: description
        $firstLine = $type;

        if ($scope !== '') {
            $firstLine .= "({$scope})";
        }

        if ($isBreakingChange) {
            $firstLine .= '!';
        }

        $firstLine .= ": {$description}";

        // Monta a mensagem completa
        $message = $firstLine;

        if ($body !== '') {
            $message .= "\n\n{$body}";
        }

        if ($isBreakingChange && $body !== '') {
            $message .= "\n\nBREAKING CHANGE: {$description}";
        }

        return $message;
    }

    /**
     * Presents the message to the user and processes the choice.
     *
     */
    private function handleUserChoice(GitService $gitService, string $commitMessage, string $diff): int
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
                    $newMessage = $this->generateCommitMessage($diff);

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
        // Usa proc_open diretamente pois o GitService não expõe git add
        proc_open(
            'git add -A',
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            base_path(),
        );

        fclose($pipes[1]);
        fclose($pipes[2]);
    }
}
