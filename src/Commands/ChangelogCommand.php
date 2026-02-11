<?php

namespace LaravelGitAi\Commands;

use Illuminate\Console\Command;
use LaravelGitAi\Contracts\AiService;
use LaravelGitAi\Enums\CommitType;
use LaravelGitAi\Services\GitService;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\text;
use function Laravel\Prompts\warning;

/**
 * Artisan command to automatically generate changelogs from commits between two repository tags.
 *
 * Reads commits, groups by Conventional Commits type, and uses AI to generate readable descriptions.
 */
class ChangelogCommand extends Command
{
    protected $signature = 'git:changelog
                            {--from= : Starting tag or commit hash}
                            {--to= : Ending tag or commit hash (default: HEAD)}
                            {--tag= : Version tag for the changelog header}
                            {--dry-run : Preview the changelog without writing to file}';

    protected $description = 'Generate a changelog from commits using AI';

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

        $from = $this->resolveFromReference($gitService);
        $to = $this->option('to') ?? 'HEAD';

        if ($from === null) {
            error('Could not determine a starting point. Use --from to specify a tag or commit hash.');

            return self::FAILURE;
        }

        $commits = $gitService->getCommitsBetween($from, $to);

        if (empty($commits)) {
            warning("No commits found between {$from} and {$to}.");

            return self::SUCCESS;
        }

        info("Found " . count($commits) . " commits between {$from} and {$to}.");

        $grouped = $this->groupCommitsByType($commits);
        $changelog = $this->generateChangelog($aiService, $grouped);

        if ($changelog === null) {
            return self::FAILURE;
        }

        $versionTag = $this->option('tag') ?? $this->askVersionTag();
        $formattedChangelog = $this->formatChangelog($versionTag, $changelog);

        $this->newLine();
        note("Preview:\n{$formattedChangelog}");

        if ($this->option('dry-run')) {
            info('Dry run complete. No files were written.');

            return self::SUCCESS;
        }

        if (! confirm('Write this changelog to file?', true)) {
            warning('Changelog generation cancelled.');

            return self::SUCCESS;
        }

        return $this->writeChangelog($formattedChangelog);
    }

    /**
     * Resolve the starting reference for commit lookup.
     * Priority: --from option > latest tag > first commit.
     */
    private function resolveFromReference(GitService $gitService): ?string
    {
        if ($this->option('from')) {
            return $this->option('from');
        }

        $latestTag = $gitService->getLatestTag();

        if ($latestTag !== null) {
            info("Using latest tag as starting point: {$latestTag}");

            return $latestTag;
        }

        $firstCommit = $gitService->getFirstCommitHash();

        if ($firstCommit !== null) {
            info('No tags found. Using first commit as starting point.');

            return $firstCommit;
        }

        return null;
    }

    /**
     * Groups commits by their Conventional Commits type.
     *
     * @param array<int, array{hash: string, message: string}> $commits
     * @return array<string, array<string>> Commits grouped by type.
     */
    private function groupCommitsByType(array $commits): array
    {
        $grouped = [];

        foreach ($commits as $commit) {
            $parsed = $this->parseConventionalCommit($commit['message']);

            if ($parsed === null) {
                $grouped['other'][] = $commit['message'];

                continue;
            }

            $grouped[$parsed['type']][] = $parsed['full_message'];
        }

        return $grouped;
    }

    /**
     * Parses a message in Conventional Commits format.
     *
     * @return array{type: string, scope: string|null, description: string, full_message: string}|null
     */
    private function parseConventionalCommit(string $message): ?array
    {
        $pattern = '/^(?<type>[a-z]+)(?:\((?<scope>[^)]+)\))?!?:\s*(?<description>.+)$/i';

        if (! preg_match($pattern, $message, $matches)) {
            return null;
        }

        return [
            'type' => strtolower($matches['type']),
            'scope' => $matches['scope'] ?? null,
            'description' => $matches['description'],
            'full_message' => $message,
        ];
    }

    /**
     * Generates the changelog using the AI service.
     *
     * @param array<string, array<string>> $groupedCommits Commits grouped by type.
     * @return array<int, array{type: string, entries: array<string>}>|null
     */
    private function generateChangelog(AiService $aiService, array $groupedCommits): ?array
    {
        $prompt = "Generate a changelog from these grouped commits:\n\n";

        foreach ($groupedCommits as $type => $messages) {
            $prompt .= "## {$type}\n";
            foreach ($messages as $message) {
                $prompt .= "- {$message}\n";
            }
            $prompt .= "\n";
        }

        try {
            $response = spin(
                callback: fn () => $aiService->generateChangelog($prompt),
                message: 'Generating changelog...',
            );

            return $response['sections'] ?? [];
        } catch (\Throwable $e) {
            error("Failed to generate changelog: {$e->getMessage()}");

            return null;
        }
    }

    /**
     * Formats the changelog as Markdown.
     *
     * @param string $versionTag The version tag for the header.
     * @param array<int, array{type: string, entries: array<string>}> $sections The changelog sections.
     */
    private function formatChangelog(string $versionTag, array $sections): string
    {
        $withEmojis = config('git-ai.changelog.with_emojis', true);
        $date = now()->format('Y-m-d');

        $lines = ["## [{$versionTag}] - {$date}", ''];

        foreach ($sections as $section) {
            $type = $section['type'] ?? 'other';
            $entries = $section['entries'] ?? [];

            if (empty($entries)) {
                continue;
            }

            $commitType = CommitType::tryFrom($type);
            $label = $commitType?->label() ?? ucfirst($type);
            $emoji = $withEmojis && $commitType ? "{$commitType->emoji()} " : '';

            $lines[] = "### {$emoji}{$label}";
            $lines[] = '';

            foreach ($entries as $entry) {
                $lines[] = "- {$entry}";
            }

            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    /**
     * Asks the user which version tag to use.
     */
    private function askVersionTag(): string
    {
        return text(
            label: 'What version tag should this changelog use?',
            placeholder: 'v1.0.0',
            required: true,
            hint: 'This will be used as the header (e.g., v1.0.0, v2.1.0)',
        );
    }

    /**
     * Writes the changelog to file.
     */
    private function writeChangelog(string $newContent): int
    {
        $changelogPath = base_path(config('git-ai.changelog.path', 'CHANGELOG.md'));

        $existingContent = '';
        $header = "# Changelog\n\nAll notable changes to this project will be documented in this file.\n\n";

        if (file_exists($changelogPath)) {
            $existingContent = file_get_contents($changelogPath);

            // Remove existing header to avoid duplication
            $existingContent = preg_replace('/^# Changelog\n+.*?(?=## \[)/s', '', $existingContent) ?? $existingContent;
        }

        $fullContent = $header . $newContent . $existingContent;

        file_put_contents($changelogPath, $fullContent);

        info("Changelog written to {$changelogPath}");

        return self::SUCCESS;
    }
}
