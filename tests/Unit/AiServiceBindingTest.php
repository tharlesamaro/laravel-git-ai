<?php

use LaravelGitAi\Contracts\AiService;
use LaravelGitAi\Services\AgentAiService;
use LaravelGitAi\Services\ClaudeCodeAiService;

describe('AiService Binding', function () {

    it('resolves AgentAiService by default', function () {
        config(['git-ai.provider' => 'anthropic']);

        // Re-bind to pick up config change
        $this->app->singleton(AiService::class, function () {
            return config('git-ai.provider') === 'claude-code'
                ? new ClaudeCodeAiService
                : new AgentAiService;
        });

        $service = $this->app->make(AiService::class);

        expect($service)->toBeInstanceOf(AgentAiService::class);
    });

    it('resolves AgentAiService for openai provider', function () {
        config(['git-ai.provider' => 'openai']);

        $this->app->singleton(AiService::class, function () {
            return config('git-ai.provider') === 'claude-code'
                ? new ClaudeCodeAiService
                : new AgentAiService;
        });

        $service = $this->app->make(AiService::class);

        expect($service)->toBeInstanceOf(AgentAiService::class);
    });

    it('resolves ClaudeCodeAiService for claude-code provider', function () {
        config(['git-ai.provider' => 'claude-code']);

        $this->app->singleton(AiService::class, function () {
            return config('git-ai.provider') === 'claude-code'
                ? new ClaudeCodeAiService
                : new AgentAiService;
        });

        $service = $this->app->make(AiService::class);

        expect($service)->toBeInstanceOf(ClaudeCodeAiService::class);
    });

    it('AiService contract defines required methods', function () {
        $reflection = new ReflectionClass(AiService::class);

        expect($reflection->isInterface())->toBeTrue()
            ->and($reflection->hasMethod('generateCommitMessage'))->toBeTrue()
            ->and($reflection->hasMethod('generateChangelog'))->toBeTrue();
    });

});
