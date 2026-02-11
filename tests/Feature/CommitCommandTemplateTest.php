<?php

use LaravelGitAi\Contracts\AiService;
use LaravelGitAi\Services\GitService;

describe('CommitCommand with templates', function () {

    it('fails with invalid template name', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(true);

        $this->app->instance(GitService::class, $mockGitService);

        config(['git-ai.templates.presets' => []]);

        $this->artisan('git:commit --template=nonexistent')
            ->expectsOutputToContain('Unknown commit template')
            ->assertExitCode(1);
    });

    it('accepts minimal template flag', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(true);
        $mockGitService->shouldReceive('hasStagedChanges')->andReturn(false);

        $this->app->instance(GitService::class, $mockGitService);

        $this->artisan('git:commit --template=minimal')
            ->expectsOutputToContain('No staged changes')
            ->assertExitCode(1);
    });

    it('accepts detailed template flag', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(true);
        $mockGitService->shouldReceive('hasStagedChanges')->andReturn(false);

        $this->app->instance(GitService::class, $mockGitService);

        $this->artisan('git:commit --template=detailed')
            ->expectsOutputToContain('No staged changes')
            ->assertExitCode(1);
    });

    it('accepts no-body flag', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(true);
        $mockGitService->shouldReceive('hasStagedChanges')->andReturn(false);

        $this->app->instance(GitService::class, $mockGitService);

        $this->artisan('git:commit --no-body')
            ->expectsOutputToContain('No staged changes')
            ->assertExitCode(1);
    });

    it('accepts footer flag', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(true);
        $mockGitService->shouldReceive('hasStagedChanges')->andReturn(false);

        $this->app->instance(GitService::class, $mockGitService);

        $this->artisan('git:commit --footer="Signed-off-by: Test"')
            ->expectsOutputToContain('No staged changes')
            ->assertExitCode(1);
    });

    it('uses default template from config', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(true);
        $mockGitService->shouldReceive('hasStagedChanges')->andReturn(false);

        $this->app->instance(GitService::class, $mockGitService);

        config(['git-ai.templates.default' => 'minimal']);

        $this->artisan('git:commit')
            ->expectsOutputToContain('No staged changes')
            ->assertExitCode(1);
    });

});
