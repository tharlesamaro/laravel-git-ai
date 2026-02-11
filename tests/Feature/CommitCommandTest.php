<?php

use LaravelGitAi\Services\GitService;

describe('CommitCommand', function () {

    it('fails when not in a git repository', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(false);

        $this->app->instance(GitService::class, $mockGitService);

        $this->artisan('git:commit')
            ->expectsOutputToContain('not a Git repository')
            ->assertExitCode(1);
    });

    it('warns when no staged changes exist', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(true);
        $mockGitService->shouldReceive('hasStagedChanges')->andReturn(false);

        $this->app->instance(GitService::class, $mockGitService);

        $this->artisan('git:commit')
            ->expectsOutputToContain('No staged changes')
            ->assertExitCode(1);
    });

    it('stages all changes when --all flag is provided', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(true);
        $mockGitService->shouldReceive('addAll')->once();
        $mockGitService->shouldReceive('hasStagedChanges')->andReturn(false);

        $this->app->instance(GitService::class, $mockGitService);

        // With --all but still no changes, should fail with the same message
        $this->artisan('git:commit --all')
            ->expectsOutputToContain('No staged changes')
            ->assertExitCode(1);
    });

});
