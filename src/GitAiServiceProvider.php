<?php

namespace LaravelGitAi;

use Illuminate\Support\ServiceProvider;
use LaravelGitAi\Commands\ChangelogCommand;
use LaravelGitAi\Commands\CommitCommand;
use LaravelGitAi\Commands\SetupCommand;
use LaravelGitAi\Contracts\AiService;
use LaravelGitAi\Services\AgentAiService;
use LaravelGitAi\Services\ClaudeCodeAiService;
use LaravelGitAi\Services\GitService;

/**
 * Service Provider for the Laravel Git AI package.
 *
 * Registers Artisan commands, publishes configuration and binds GitService to the container.
 */
class GitAiServiceProvider extends ServiceProvider
{
    /**
     * Register package services in the container.
     *
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/git-ai.php', 'git-ai'
        );

        $this->app->singleton(GitService::class, function () {
            return new GitService(base_path());
        });

        $this->app->singleton(AiService::class, function () {
            return config('git-ai.provider') === 'claude-code'
                ? new ClaudeCodeAiService
                : new AgentAiService;
        });
    }

    /**
     * Execute package bootstrap actions.
     *
     * @return void
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/git-ai.php' => config_path('git-ai.php'),
            ], 'git-ai-config');

            $this->commands([
                SetupCommand::class,
                CommitCommand::class,
                ChangelogCommand::class,
            ]);
        }
    }
}
