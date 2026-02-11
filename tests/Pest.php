<?php

use LaravelGitAi\GitAiServiceProvider;
use Orchestra\Testbench\TestCase;

uses(TestCase::class)
    ->beforeEach(function () {
        $this->app['config']->set('git-ai.provider', 'anthropic');
        $this->app['config']->set('git-ai.language', 'en');
        $this->app['config']->set('git-ai.scopes', []);
        $this->app['config']->set('git-ai.types', []);
        $this->app['config']->set('git-ai.max_diff_size', 15000);
        $this->app['config']->set('git-ai.changelog.path', 'CHANGELOG.md');
        $this->app['config']->set('git-ai.changelog.with_emojis', true);
        $this->app['config']->set('git-ai.hook.enabled', false);
        $this->app['config']->set('git-ai.hook.strict', true);
    })
    ->in('Feature');

uses()
    ->in('Unit');

/**
 * Retorna os service providers do pacote para o Testbench.
 */
function getPackageProviders(): array
{
    return [GitAiServiceProvider::class];
}
