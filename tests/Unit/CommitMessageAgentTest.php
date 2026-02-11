<?php

use LaravelGitAi\Agents\CommitMessageAgent;

describe('CommitMessageAgent', function () {

    it('creates an agent with default parameters', function () {
        $agent = new CommitMessageAgent();

        expect($agent)->toBeInstanceOf(CommitMessageAgent::class);
    });

    it('generates instructions containing conventional commits types', function () {
        $agent = new CommitMessageAgent();
        $instructions = $agent->instructions();

        expect((string) $instructions)
            ->toContain('feat')
            ->toContain('fix')
            ->toContain('docs')
            ->toContain('refactor')
            ->toContain('Conventional Commits');
    });

    it('includes english language instruction by default', function () {
        $agent = new CommitMessageAgent(language: 'en');
        $instructions = (string) $agent->instructions();

        expect($instructions)->toContain('Write the description and body in English');
    });

    it('includes portuguese language instruction when configured', function () {
        $agent = new CommitMessageAgent(language: 'pt-BR');
        $instructions = (string) $agent->instructions();

        expect($instructions)
            ->toContain('Brazilian Portuguese')
            ->toContain('type and scope MUST remain in English');
    });

    it('includes allowed scopes in instructions', function () {
        $agent = new CommitMessageAgent(allowedScopes: ['auth', 'api', 'ui']);
        $instructions = (string) $agent->instructions();

        expect($instructions)
            ->toContain('auth')
            ->toContain('api')
            ->toContain('ui')
            ->toContain('MUST be one of');
    });

    it('allows any scope when none are configured', function () {
        $agent = new CommitMessageAgent(allowedScopes: []);
        $instructions = (string) $agent->instructions();

        expect($instructions)->toContain('Choose an appropriate scope');
    });

    it('includes allowed types restriction in instructions', function () {
        $agent = new CommitMessageAgent(allowedTypes: ['feat', 'fix', 'docs']);
        $instructions = (string) $agent->instructions();

        expect($instructions)->toContain('Only use these commit types: feat, fix, docs');
    });

    it('defines a valid structured output schema', function () {
        $agent = new CommitMessageAgent();

        // Verify that the schema method exists and is public
        $schemaMethod = new ReflectionMethod($agent, 'schema');

        expect($schemaMethod->isPublic())->toBeTrue();
    });

    it('includes auto body instruction by default', function () {
        $agent = new CommitMessageAgent();
        $instructions = (string) $agent->instructions();

        expect($instructions)->toContain('SHOULD explain WHAT changed and WHY');
    });

    it('includes always body instruction when bodyPreference is always', function () {
        $agent = new CommitMessageAgent(bodyPreference: 'always');
        $instructions = (string) $agent->instructions();

        expect($instructions)
            ->toContain('MUST always be provided')
            ->toContain('Never leave it empty');
    });

    it('includes default body instruction when bodyPreference is never', function () {
        $agent = new CommitMessageAgent(bodyPreference: 'never');
        $instructions = (string) $agent->instructions();

        expect($instructions)->toContain('SHOULD explain WHAT changed and WHY');
    });

});
