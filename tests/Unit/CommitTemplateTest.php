<?php

use LaravelGitAi\Support\CommitTemplate;

describe('CommitTemplate', function () {

    it('creates with default values', function () {
        $template = new CommitTemplate();

        expect($template->body)->toBe('auto')
            ->and($template->breakingChangeFooter)->toBeTrue()
            ->and($template->coAuthoredBy)->toBeFalse()
            ->and($template->footerLines)->toBe([]);
    });

    it('creates with custom values', function () {
        $template = new CommitTemplate(
            body: 'always',
            breakingChangeFooter: false,
            coAuthoredBy: true,
            footerLines: ['Signed-off-by: Test <test@example.com>'],
        );

        expect($template->body)->toBe('always')
            ->and($template->breakingChangeFooter)->toBeFalse()
            ->and($template->coAuthoredBy)->toBeTrue()
            ->and($template->footerLines)->toBe(['Signed-off-by: Test <test@example.com>']);
    });

    it('throws exception for invalid body preference', function () {
        new CommitTemplate(body: 'invalid');
    })->throws(InvalidArgumentException::class, "Invalid body preference: 'invalid'");

    it('accepts auto body preference', function () {
        $template = new CommitTemplate(body: 'auto');
        expect($template->body)->toBe('auto');
    });

    it('accepts always body preference', function () {
        $template = new CommitTemplate(body: 'always');
        expect($template->body)->toBe('always');
    });

    it('accepts never body preference', function () {
        $template = new CommitTemplate(body: 'never');
        expect($template->body)->toBe('never');
    });

    it('resolves minimal built-in template', function () {
        $template = CommitTemplate::resolve('minimal');

        expect($template->body)->toBe('never')
            ->and($template->breakingChangeFooter)->toBeFalse()
            ->and($template->coAuthoredBy)->toBeFalse()
            ->and($template->footerLines)->toBe([]);
    });

    it('resolves detailed built-in template', function () {
        $template = CommitTemplate::resolve('detailed');

        expect($template->body)->toBe('always')
            ->and($template->breakingChangeFooter)->toBeTrue()
            ->and($template->coAuthoredBy)->toBeFalse()
            ->and($template->footerLines)->toBe([]);
    });

    it('resolves from commit config when no template name', function () {
        config([
            'git-ai.templates.default' => null,
            'git-ai.commit.body' => 'always',
            'git-ai.commit.footer.breaking_change' => false,
            'git-ai.commit.footer.co_authored_by' => true,
            'git-ai.commit.footer.lines' => ['Signed-off-by: Team'],
        ]);

        $template = CommitTemplate::resolve(null);

        expect($template->body)->toBe('always')
            ->and($template->breakingChangeFooter)->toBeFalse()
            ->and($template->coAuthoredBy)->toBeTrue()
            ->and($template->footerLines)->toBe(['Signed-off-by: Team']);
    });

    it('resolves custom preset from config', function () {
        config([
            'git-ai.templates.presets' => [
                'my-team' => [
                    'body' => 'always',
                    'footer' => [
                        'breaking_change' => true,
                        'co_authored_by' => false,
                        'lines' => ['Signed-off-by: Team <team@example.com>'],
                    ],
                ],
            ],
        ]);

        $template = CommitTemplate::resolve('my-team');

        expect($template->body)->toBe('always')
            ->and($template->breakingChangeFooter)->toBeTrue()
            ->and($template->coAuthoredBy)->toBeFalse()
            ->and($template->footerLines)->toBe(['Signed-off-by: Team <team@example.com>']);
    });

    it('throws exception for unknown template name', function () {
        config(['git-ai.templates.presets' => []]);

        CommitTemplate::resolve('nonexistent');
    })->throws(InvalidArgumentException::class, "Unknown commit template: 'nonexistent'");

    it('includes available template names in error message', function () {
        config([
            'git-ai.templates.presets' => [
                'my-preset' => ['body' => 'auto'],
            ],
        ]);

        try {
            CommitTemplate::resolve('wrong');
        } catch (InvalidArgumentException $e) {
            expect($e->getMessage())
                ->toContain('minimal')
                ->toContain('detailed')
                ->toContain('my-preset');
        }
    });

    it('applies body override via withOverrides', function () {
        $template = new CommitTemplate(body: 'auto');
        $overridden = $template->withOverrides(body: 'never');

        expect($overridden->body)->toBe('never')
            ->and($template->body)->toBe('auto'); // original unchanged
    });

    it('applies footer override via withOverrides', function () {
        $template = new CommitTemplate(footerLines: ['Line 1']);
        $overridden = $template->withOverrides(extraFooterLines: ['Line 2']);

        expect($overridden->footerLines)->toBe(['Line 1', 'Line 2'])
            ->and($template->footerLines)->toBe(['Line 1']); // original unchanged
    });

    it('preserves other fields when applying overrides', function () {
        $template = new CommitTemplate(
            body: 'always',
            breakingChangeFooter: false,
            coAuthoredBy: true,
            footerLines: ['existing'],
        );

        $overridden = $template->withOverrides(body: 'never');

        expect($overridden->breakingChangeFooter)->toBeFalse()
            ->and($overridden->coAuthoredBy)->toBeTrue()
            ->and($overridden->footerLines)->toBe(['existing']);
    });

    it('builds from array with all fields', function () {
        $template = CommitTemplate::fromArray([
            'body' => 'never',
            'footer' => [
                'breaking_change' => false,
                'co_authored_by' => true,
                'lines' => ['Custom footer'],
            ],
        ]);

        expect($template->body)->toBe('never')
            ->and($template->breakingChangeFooter)->toBeFalse()
            ->and($template->coAuthoredBy)->toBeTrue()
            ->and($template->footerLines)->toBe(['Custom footer']);
    });

    it('builds from array with defaults for missing fields', function () {
        $template = CommitTemplate::fromArray([]);

        expect($template->body)->toBe('auto')
            ->and($template->breakingChangeFooter)->toBeTrue()
            ->and($template->coAuthoredBy)->toBeFalse()
            ->and($template->footerLines)->toBe([]);
    });

    it('resolves default template from config', function () {
        config([
            'git-ai.templates.default' => 'minimal',
        ]);

        $template = CommitTemplate::resolve();

        expect($template->body)->toBe('never')
            ->and($template->breakingChangeFooter)->toBeFalse();
    });

});
