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
        $installHook = $this->askHook($gitService);

        $this->writeConfig($provider, $language, $scopes, $types, $installHook);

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
     * Pergunta qual provider de IA usar.
     */
    private function askProvider(): string
    {
        return select(
            label: 'Which AI provider do you want to use?',
            options: [
                'anthropic' => 'Anthropic (Claude)',
                'openai' => 'OpenAI (GPT)',
            ],
            default: 'anthropic',
        );
    }

    /**
     * Pergunta o idioma das mensagens de commit.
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
     * Pergunta os escopos permitidos no projeto.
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
     * Pergunta se deseja limitar os tipos de commit permitidos.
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
     * Pergunta se deseja instalar o git hook de validação.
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
     * Escreve as configurações no arquivo config/git-ai.php.
     */
    private function writeConfig(string $provider, string $language, array $scopes, array $types, bool $hookEnabled): void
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
     * Instala o git hook de validação de commits.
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
     * Exibe dicas sobre variáveis de ambiente necessárias.
     */
    private function writeEnvHints(string $provider, string $language): void
    {
        $this->newLine();
        note('Add these to your .env file:');
        $this->newLine();

        $envKey = $provider === 'anthropic' ? 'ANTHROPIC_API_KEY' : 'OPENAI_API_KEY';

        $this->line("  <fg=yellow>{$envKey}</>=your-api-key");
        $this->line("  <fg=yellow>GIT_AI_PROVIDER</>={$provider}");
        $this->line("  <fg=yellow>GIT_AI_LANGUAGE</>={$language}");
    }

    /**
     * Converte um array PHP para sua representação em string para escrita no arquivo de config.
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
