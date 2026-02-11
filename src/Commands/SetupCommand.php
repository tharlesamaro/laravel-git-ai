<?php

namespace LaravelGitAi\Commands;

use Illuminate\Console\Command;
use LaravelGitAi\Enums\CommitType;
use LaravelGitAi\Services\GitService;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\note;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Artisan command for interactive package configuration.
 *
 * Collects user preferences (language, provider, scopes, etc.) and saves to the configuration file. Optionally installs the commit validation git hook.
 */
class SetupCommand extends Command
{
    protected $signature = 'git:setup';

    protected $description = 'Interactive setup for Laravel Git AI configuration';

    /**
     * Executes the command.
     *
     */
    public function handle(GitService $gitService): int
    {
        info('🚀 Laravel Git AI - Setup');
        note('This wizard will configure your AI-powered Git workflow.');
        $this->newLine();

        $provider = $this->askProvider();
        $language = $this->askLanguage();
        $scopes = $this->askScopes();
        $types = $this->askTypes();
        $bodyPreference = $this->askBodyPreference();
        $installHook = $this->askHook($gitService);

        $this->writeConfig($provider, $language, $scopes, $types, $bodyPreference, $installHook);

        if ($installHook) {
            $this->installGitHook($gitService);
        }

        $this->writeEnvHints($provider, $language);

        $this->newLine();
        info('✅ Setup complete! You can now use:');
        note('  php artisan git:commit     - Generate AI commit messages');
        note('  php artisan git:changelog  - Generate changelogs');
        $this->newLine();

        return self::SUCCESS;
    }

    /**
     * Asks which AI provider to use.
     */
    private function askProvider(): string
    {
        return select(
            label: 'Which AI provider do you want to use?',
            options: [
                'anthropic' => 'Anthropic (Claude API)',
                'openai' => 'OpenAI (GPT API)',
                'claude-code' => 'Claude Code (CLI - uses existing subscription)',
            ],
            default: 'anthropic',
        );
    }

    /**
     * Asks the language for commit messages.
     */
    private function askLanguage(): string
    {
        return select(
            label: 'What language should commit messages be written in?',
            options: [
                'en' => 'English',
                'pt-BR' => 'Português (Brasil)',
                'es' => 'Español',
                'fr' => 'Français',
                'de' => 'Deutsch',
                'it' => 'Italiano',
                'ja' => '日本語',
                'ko' => '한국어',
                'zh' => '中文',
            ],
            default: 'en',
        );
    }

    /**
     * Asks for allowed commit scopes in the project.
     */
    private function askScopes(): array
    {
        $defineScopes = confirm(
            label: 'Do you want to define allowed commit scopes for this project?',
            default: false,
            hint: 'Scopes help categorize changes (e.g., auth, api, ui, database)',
        );

        if (! $defineScopes) {
            return [];
        }

        $scopesInput = text(
            label: 'Enter the allowed scopes (comma-separated):',
            placeholder: 'auth, api, ui, database, config',
            required: true,
            hint: 'Example: auth, api, ui, database, config',
        );

        return array_map('trim', explode(',', $scopesInput));
    }

    /**
     * Asks whether to restrict allowed commit types.
     */
    private function askTypes(): array
    {
        $limitTypes = confirm(
            label: 'Do you want to restrict which commit types are allowed?',
            default: false,
            hint: 'By default, all Conventional Commits types are allowed',
        );

        if (! $limitTypes) {
            return [];
        }

        $options = collect(CommitType::cases())
            ->mapWithKeys(fn (CommitType $type) => [$type->value => "{$type->value}: {$type->description()}"])
            ->all();

        return multiselect(
            label: 'Select the allowed commit types:',
            options: $options,
            default: ['feat', 'fix', 'docs', 'refactor', 'test', 'chore'],
            hint: 'Use space to select, enter to confirm',
        );
    }

    /**
     * Asks how commit message body should be handled.
     */
    private function askBodyPreference(): string
    {
        return select(
            label: 'How should commit message body be handled?',
            options: [
                'auto' => 'Auto (AI decides when body is useful)',
                'always' => 'Always include a body',
                'never' => 'Never include a body (minimal commits)',
            ],
            default: 'auto',
        );
    }

    /**
     * Asks whether to install the commit validation git hook.
     */
    private function askHook(GitService $gitService): bool
    {
        if (! $gitService->isGitRepository()) {
            note('⚠️  Not a Git repository. Skipping hook installation.');

            return false;
        }

        return confirm(
            label: 'Install a Git hook to validate commit messages?',
            default: true,
            hint: 'This will reject commits that do not follow Conventional Commits format',
        );
    }

    /**
     * Writes the configuration to the config/git-ai.php file.
     */
    private function writeConfig(string $provider, string $language, array $scopes, array $types, string $bodyPreference, bool $hookEnabled): void
    {
        $scopesString = $this->arrayToPhpString($scopes);
        $typesString = $this->arrayToPhpString($types);
        $hookEnabledString = $hookEnabled ? 'true' : 'false';

        $config = <<<PHP
        <?php

        return [

            'provider' => env('GIT_AI_PROVIDER', '{$provider}'),

            'model' => env('GIT_AI_MODEL'),

            'language' => env('GIT_AI_LANGUAGE', '{$language}'),

            'scopes' => {$scopesString},

            'types' => {$typesString},

            'max_diff_size' => env('GIT_AI_MAX_DIFF_SIZE', 15000),

            'commit' => [
                'body' => env('GIT_AI_COMMIT_BODY', '{$bodyPreference}'),
                'footer' => [
                    'breaking_change' => true,
                    'co_authored_by' => env('GIT_AI_CO_AUTHORED_BY', false),
                    'lines' => [],
                ],
            ],

            'templates' => [
                'default' => env('GIT_AI_TEMPLATE'),
                'presets' => [],
            ],

            'changelog' => [
                'path' => 'CHANGELOG.md',
                'with_emojis' => true,
            ],

            'hook' => [
                'enabled' => {$hookEnabledString},
                'strict' => true,
            ],

        ];
        PHP;

        $configPath = config_path('git-ai.php');
        file_put_contents($configPath, $config);

        info("Configuration written to {$configPath}");
    }

    /**
     * Installs the commit validation git hook.
     */
    private function installGitHook(GitService $gitService): void
    {
        $hooksPath = $gitService->getHooksPath();
        $hookFile = $hooksPath.'/commit-msg';
        $stubPath = dirname(__DIR__, 2).'/stubs/commit-msg';

        if (! file_exists($stubPath)) {
            error('Hook stub file not found.');

            return;
        }

        copy($stubPath, $hookFile);
        chmod($hookFile, 0755);

        info("Git hook installed at {$hookFile}");
    }

    /**
     * Displays hints about required environment variables.
     */
    private function writeEnvHints(string $provider, string $language): void
    {
        $this->newLine();
        note('Add these to your .env file:');
        $this->newLine();

        if ($provider === 'claude-code') {
            $this->line("  <fg=yellow>GIT_AI_PROVIDER</>={$provider}");
            $this->line("  <fg=yellow>GIT_AI_LANGUAGE</>={$language}");
            $this->newLine();
            note('No API key required. Make sure Claude Code CLI is installed and configured on your machine.');
            note('Install it from: https://docs.anthropic.com/en/docs/claude-code');
        } else {
            $envKey = $provider === 'anthropic' ? 'ANTHROPIC_API_KEY' : 'OPENAI_API_KEY';

            $this->line("  <fg=yellow>{$envKey}</>=your-api-key");
            $this->line("  <fg=yellow>GIT_AI_PROVIDER</>={$provider}");
            $this->line("  <fg=yellow>GIT_AI_LANGUAGE</>={$language}");
        }
    }

    /**
     * Converts a PHP array to its string representation for writing to the config file.
     */
    private function arrayToPhpString(array $items): string
    {
        if (empty($items)) {
            return '[]';
        }

        $formatted = collect($items)
            ->map(fn (string $item) => "        '{$item}'")
            ->implode(",\n");

        return "[\n{$formatted},\n    ]";
    }
}
