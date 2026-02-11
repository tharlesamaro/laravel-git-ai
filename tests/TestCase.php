<?php

namespace LaravelGitAi\Tests;

use LaravelGitAi\GitAiServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Get package providers.
     */
    protected function getPackageProviders($app): array
    {
        return [
            GitAiServiceProvider::class,
        ];
    }

    /**
     * Define environment setup.
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('git-ai.provider', 'anthropic');
        $app['config']->set('git-ai.language', 'en');
        $app['config']->set('git-ai.scopes', []);
        $app['config']->set('git-ai.types', []);
        $app['config']->set('git-ai.max_diff_size', 15000);
        $app['config']->set('git-ai.changelog.path', 'CHANGELOG.md');
        $app['config']->set('git-ai.changelog.with_emojis', true);
        $app['config']->set('git-ai.hook.enabled', false);
        $app['config']->set('git-ai.hook.strict', true);
    }
}
