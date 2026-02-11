<?php

use LaravelGitAi\Services\ClaudeCodeAiService;

describe('ClaudeCodeAiService', function () {

    it('can be instantiated', function () {
        $service = new ClaudeCodeAiService;

        expect($service)->toBeInstanceOf(ClaudeCodeAiService::class);
    });

    it('parses valid commit message JSON response', function () {
        $service = new ClaudeCodeAiService;

        $json = json_encode([
            'type' => 'feat',
            'scope' => 'auth',
            'description' => 'add login endpoint',
            'body' => 'Implements JWT-based authentication',
            'is_breaking_change' => false,
        ]);

        $method = new ReflectionMethod($service, 'parseJsonResponse');

        $result = $method->invoke($service, $json, ['type', 'scope', 'description', 'body', 'is_breaking_change']);

        expect($result)
            ->toBeArray()
            ->toHaveKey('type', 'feat')
            ->toHaveKey('scope', 'auth')
            ->toHaveKey('description', 'add login endpoint')
            ->toHaveKey('body', 'Implements JWT-based authentication')
            ->toHaveKey('is_breaking_change', false);
    });

    it('parses JSON wrapped in markdown code fences', function () {
        $service = new ClaudeCodeAiService;

        $text = "```json\n" . json_encode([
            'type' => 'fix',
            'scope' => '',
            'description' => 'resolve null pointer',
            'body' => '',
            'is_breaking_change' => false,
        ]) . "\n```";

        $method = new ReflectionMethod($service, 'parseJsonResponse');

        $result = $method->invoke($service, $text, ['type', 'description']);

        expect($result)
            ->toBeArray()
            ->toHaveKey('type', 'fix')
            ->toHaveKey('description', 'resolve null pointer');
    });

    it('throws exception for invalid JSON response', function () {
        $service = new ClaudeCodeAiService;

        $method = new ReflectionMethod($service, 'parseJsonResponse');

        $method->invoke($service, 'not json at all', ['type']);
    })->throws(RuntimeException::class, 'Failed to parse AI response as JSON');

    it('throws exception when required keys are missing', function () {
        $service = new ClaudeCodeAiService;

        $json = json_encode(['type' => 'feat']);

        $method = new ReflectionMethod($service, 'parseJsonResponse');

        $method->invoke($service, $json, ['type', 'description']);
    })->throws(RuntimeException::class, 'missing required key: "description"');

    it('parses valid changelog JSON response', function () {
        $service = new ClaudeCodeAiService;

        $json = json_encode([
            'sections' => [
                [
                    'type' => 'feat',
                    'entries' => ['Added new login page', 'Added password reset'],
                ],
                [
                    'type' => 'fix',
                    'entries' => ['Fixed session timeout bug'],
                ],
            ],
        ]);

        $method = new ReflectionMethod($service, 'parseJsonResponse');

        $result = $method->invoke($service, $json, ['sections']);

        expect($result)
            ->toBeArray()
            ->toHaveKey('sections')
            ->and($result['sections'])->toHaveCount(2)
            ->and($result['sections'][0]['type'])->toBe('feat')
            ->and($result['sections'][0]['entries'])->toHaveCount(2)
            ->and($result['sections'][1]['type'])->toBe('fix');
    });

    it('builds commit message prompt with language instruction', function () {
        $service = new ClaudeCodeAiService;

        config(['git-ai.language' => 'pt-BR']);
        config(['git-ai.scopes' => []]);
        config(['git-ai.types' => []]);

        $method = new ReflectionMethod($service, 'buildCommitMessagePrompt');

        $prompt = $method->invoke($service, 'diff --git a/file.php');

        expect($prompt)
            ->toContain('Brazilian Portuguese')
            ->toContain('Conventional Commits')
            ->toContain('diff --git a/file.php')
            ->toContain('MUST respond with ONLY a valid JSON object');
    });

    it('builds commit message prompt with allowed scopes', function () {
        $service = new ClaudeCodeAiService;

        config(['git-ai.language' => 'en']);
        config(['git-ai.scopes' => ['auth', 'api']]);
        config(['git-ai.types' => []]);

        $method = new ReflectionMethod($service, 'buildCommitMessagePrompt');

        $prompt = $method->invoke($service, 'some diff');

        expect($prompt)
            ->toContain('MUST be one of: auth, api');
    });

    it('builds commit message prompt with allowed types', function () {
        $service = new ClaudeCodeAiService;

        config(['git-ai.language' => 'en']);
        config(['git-ai.scopes' => []]);
        config(['git-ai.types' => ['feat', 'fix']]);

        $method = new ReflectionMethod($service, 'buildCommitMessagePrompt');

        $prompt = $method->invoke($service, 'some diff');

        expect($prompt)
            ->toContain('Only use these commit types: feat, fix');
    });

    it('builds changelog prompt with language instruction', function () {
        $service = new ClaudeCodeAiService;

        config(['git-ai.language' => 'es']);

        $method = new ReflectionMethod($service, 'buildChangelogPrompt');

        $prompt = $method->invoke($service, '## feat\n- added feature');

        expect($prompt)
            ->toContain('es')
            ->toContain('changelog')
            ->toContain('MUST respond with ONLY a valid JSON object');
    });

    it('builds commit message prompt with auto body instruction by default', function () {
        $service = new ClaudeCodeAiService;

        config(['git-ai.language' => 'en']);
        config(['git-ai.scopes' => []]);
        config(['git-ai.types' => []]);
        config(['git-ai.commit.body' => 'auto']);

        $method = new ReflectionMethod($service, 'buildCommitMessagePrompt');

        $prompt = $method->invoke($service, 'some diff');

        expect($prompt)->toContain('SHOULD explain WHAT changed and WHY');
    });

    it('builds commit message prompt with always body instruction', function () {
        $service = new ClaudeCodeAiService;

        config(['git-ai.language' => 'en']);
        config(['git-ai.scopes' => []]);
        config(['git-ai.types' => []]);
        config(['git-ai.commit.body' => 'always']);

        $method = new ReflectionMethod($service, 'buildCommitMessagePrompt');

        $prompt = $method->invoke($service, 'some diff');

        expect($prompt)
            ->toContain('MUST always be provided')
            ->toContain('Never leave it empty');
    });

});
