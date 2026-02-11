<?php

namespace LaravelGitAi\Services;

use RuntimeException;

/**
 * Service responsible for all Git interactions.
 *
 * Encapsulates Git commands in typed and testable methods, isolating the rest of the package from process execution details.
 */
class GitService
{
    /**
     * Creates a new service instance.
     *
     */
    public function __construct(
        private ?string $workingDirectory = null,
    ) {
        $this->workingDirectory ??= base_path();
    }

    /**
     * Checks if the current directory is a Git repository.
     *
     */
    public function isGitRepository(): bool
    {
        $result = $this->runCommand('git rev-parse --is-inside-work-tree');

        return $result['exitCode'] === 0 && trim($result['output']) === 'true';
    }

    /**
     * Returns the diff of staged changes (ready to commit).
     *
     */
    public function getStagedDiff(): string
    {
        $result = $this->runCommand('git diff --staged');

        return $result['exitCode'] === 0 ? trim($result['output']) : '';
    }

    /**
     * Returns a summary of staged changes (file names and statistics).
     *
     */
    public function getStagedStat(): string
    {
        $result = $this->runCommand('git diff --staged --stat');

        return $result['exitCode'] === 0 ? trim($result['output']) : '';
    }

    /**
     * Checks if there are staged changes.
     *
     */
    public function hasStagedChanges(): bool
    {
        return $this->getStagedDiff() !== '';
    }

    /**
     * Stages all changes in the working directory.
     *
     * @return void
     */
    public function addAll(): void
    {
        $result = $this->runCommand('git add -A');

        if ($result['exitCode'] !== 0) {
            throw new RuntimeException("Git add failed: {$result['error']}");
        }
    }

    /**
     * Executes a commit with the provided message.
     *
     * @return void
     */
    public function commit(string $message): void
    {
        $escapedMessage = escapeshellarg($message);
        $result = $this->runCommand("git commit -m {$escapedMessage}");

        if ($result['exitCode'] !== 0) {
            throw new RuntimeException("Git commit failed: {$result['error']}");
        }
    }

    /**
     * Returns the list of commits between two references in Conventional Commits format.
     *
     * Each line contains: hash|complete commit message
     *
     */
    public function getCommitsBetween(string $from, string $to = 'HEAD'): array
    {
        $range = escapeshellarg("{$from}..{$to}");
        $result = $this->runCommand("git log {$range} --pretty=format:'%H|%s'");

        if ($result['exitCode'] !== 0 || trim($result['output']) === '') {
            return [];
        }

        return collect(explode("\n", trim($result['output'])))
            ->map(function (string $line) {
                $parts = explode('|', $line, 2);

                return [
                    'hash' => $parts[0] ?? '',
                    'message' => $parts[1] ?? '',
                ];
            })
            ->filter(fn (array $commit) => $commit['hash'] !== '' && $commit['message'] !== '')
            ->values()
            ->all();
    }

    /**
     * Returns the latest tag of the repository.
     *
     */
    public function getLatestTag(): ?string
    {
        $result = $this->runCommand('git describe --tags --abbrev=0');

        if ($result['exitCode'] !== 0 || trim($result['output']) === '') {
            return null;
        }

        return trim($result['output']);
    }

    /**
     * Returns all repository tags sorted by creation date (most recent first).
     *
     */
    public function getAllTags(): array
    {
        $result = $this->runCommand('git for-each-ref --sort=-committerdate --format="%(refname:short)" refs/tags');

        if ($result['exitCode'] !== 0 || trim($result['output']) === '') {
            return [];
        }

        return array_filter(explode("\n", trim($result['output'])));
    }

    /**
     * Returns the hash of the repository's first commit.
     *
     */
    public function getFirstCommitHash(): ?string
    {
        $result = $this->runCommand('git rev-list --max-parents=0 HEAD');

        if ($result['exitCode'] !== 0 || trim($result['output']) === '') {
            return null;
        }

        return trim(explode("\n", trim($result['output']))[0]);
    }

    /**
     * Checks if the git hook path exists and creates the directory if needed.
     *
     */
    public function getHooksPath(): string
    {
        $result = $this->runCommand('git config core.hooksPath');

        $hooksPath = $result['exitCode'] === 0 && trim($result['output']) !== ''
            ? trim($result['output'])
            : $this->workingDirectory.'/.git/hooks';

        if (! is_dir($hooksPath)) {
            mkdir($hooksPath, 0755, true);
        }

        return $hooksPath;
    }

    /**
     * Executes a command in the shell and returns the result.
     *
     */
    private function runCommand(string $command): array
    {
        $process = proc_open(
            $command,
            [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            $this->workingDirectory,
        );

        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        return [
            'exitCode' => $exitCode,
            'output' => $output ?: '',
            'error' => $error ?: '',
        ];
    }
}
