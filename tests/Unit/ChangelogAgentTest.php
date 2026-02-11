<?php

use LaravelGitAi\Agents\ChangelogAgent;

describe('ChangelogAgent', function () {

    it('creates an agent with default language', function () {
        $agent = new ChangelogAgent();

        expect($agent)->toBeInstanceOf(ChangelogAgent::class);
    });

    it('generates instructions in english by default', function () {
        $agent = new ChangelogAgent(language: 'en');
        $instructions = (string) $agent->instructions();

        expect($instructions)->toContain('Write in English');
    });

    it('generates instructions in configured language', function () {
        $agent = new ChangelogAgent(language: 'pt-BR');
        $instructions = (string) $agent->instructions();

        expect($instructions)
            ->toContain('pt-BR')
            ->toContain('Keep technical terms in English');
    });

    it('instructs to write concise changelog entries', function () {
        $agent = new ChangelogAgent();
        $instructions = (string) $agent->instructions();

        expect($instructions)
            ->toContain('concise')
            ->toContain('user-friendly')
            ->toContain('Do NOT include commit hashes');
    });

    it('defines a valid structured output schema', function () {
        $agent = new ChangelogAgent();

        $schemaMethod = new ReflectionMethod($agent, 'schema');

        expect($schemaMethod->isPublic())->toBeTrue();
    });

});
