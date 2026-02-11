<?php

use LaravelGitAi\Services\GitService;

describe('ChangelogCommand', function () {

    it('fails when not in a git repository', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(false);

        $this->app->instance(GitService::class, $mockGitService);

        $this->artisan('git:changelog')
            ->expectsOutputToContain('not a Git repository')
            ->assertExitCode(1);
    });

    it('warns when no commits are found between refs', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(true);
        $mockGitService->shouldReceive('getLatestTag')->andReturn('v1.0.0');
        $mockGitService->shouldReceive('getCommitsBetween')->with('v1.0.0', 'HEAD')->andReturn([]);

        $this->app->instance(GitService::class, $mockGitService);

        $this->artisan('git:changelog')
            ->expectsOutputToContain('No commits found')
            ->assertExitCode(0);
    });

    it('fails when no starting point can be determined', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(true);
        $mockGitService->shouldReceive('getLatestTag')->andReturn(null);
        $mockGitService->shouldReceive('getFirstCommitHash')->andReturn(null);

        $this->app->instance(GitService::class, $mockGitService);

        $this->artisan('git:changelog')
            ->expectsOutputToContain('Could not determine a starting point')
            ->assertExitCode(1);
    });

    it('uses --from option as starting reference', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(true);
        $mockGitService->shouldReceive('getCommitsBetween')->with('v0.5.0', 'HEAD')->andReturn([]);

        $this->app->instance(GitService::class, $mockGitService);

        $this->artisan('git:changelog --from=v0.5.0')
            ->expectsOutputToContain('No commits found')
            ->assertExitCode(0);
    });

    it('uses first commit when no tags exist', function () {
        $mockGitService = Mockery::mock(GitService::class);
        $mockGitService->shouldReceive('isGitRepository')->andReturn(true);
        $mockGitService->shouldReceive('getLatestTag')->andReturn(null);
        $mockGitService->shouldReceive('getFirstCommitHash')->andReturn('abc123');
        $mockGitService->shouldReceive('getCommitsBetween')->with('abc123', 'HEAD')->andReturn([]);

        $this->app->instance(GitService::class, $mockGitService);

        $this->artisan('git:changelog')
            ->expectsOutputToContain('No commits found')
            ->assertExitCode(0);
    });

});
