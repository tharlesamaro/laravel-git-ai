<?php

use LaravelGitAi\Services\GitService;

describe('GitService', function () {

    /**
     * Cria um repositório Git temporário para testes.
     * Retorna o caminho do diretório.
     */
    function createTempGitRepo(): string
    {
        $tempDir = sys_get_temp_dir().'/git-ai-test-'.uniqid();
        mkdir($tempDir, 0755, true);

        shell_exec("cd {$tempDir} && git init && git config user.email 'test@test.com' && git config user.name 'Test'");

        return $tempDir;
    }

    /**
     * Remove o diretório temporário.
     */
    function cleanupTempDir(string $dir): void
    {
        shell_exec("rm -rf {$dir}");
    }

    it('detects a valid git repository', function () {
        $repoPath = createTempGitRepo();

        $service = new GitService($repoPath);

        expect($service->isGitRepository())->toBeTrue();

        cleanupTempDir($repoPath);
    });

    it('detects a non-git directory', function () {
        $tempDir = sys_get_temp_dir().'/not-a-repo-'.uniqid();
        mkdir($tempDir, 0755, true);

        $service = new GitService($tempDir);

        expect($service->isGitRepository())->toBeFalse();

        cleanupTempDir($tempDir);
    });

    it('returns empty diff when nothing is staged', function () {
        $repoPath = createTempGitRepo();
        $service = new GitService($repoPath);

        expect($service->getStagedDiff())->toBe('');
        expect($service->hasStagedChanges())->toBeFalse();

        cleanupTempDir($repoPath);
    });

    it('returns diff for staged changes', function () {
        $repoPath = createTempGitRepo();

        // Cria um commit inicial para ter HEAD
        file_put_contents("{$repoPath}/initial.txt", 'initial');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'init'");

        // Cria um arquivo e faz stage
        file_put_contents("{$repoPath}/test.txt", 'hello world');
        shell_exec("cd {$repoPath} && git add test.txt");

        $service = new GitService($repoPath);

        expect($service->hasStagedChanges())->toBeTrue();
        expect($service->getStagedDiff())->toContain('hello world');

        cleanupTempDir($repoPath);
    });

    it('returns staged stat summary', function () {
        $repoPath = createTempGitRepo();

        file_put_contents("{$repoPath}/initial.txt", 'initial');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'init'");

        file_put_contents("{$repoPath}/feature.php", '<?php echo "new feature";');
        shell_exec("cd {$repoPath} && git add feature.php");

        $service = new GitService($repoPath);

        expect($service->getStagedStat())->toContain('feature.php');

        cleanupTempDir($repoPath);
    });

    it('commits with a message successfully', function () {
        $repoPath = createTempGitRepo();

        file_put_contents("{$repoPath}/file.txt", 'content');
        shell_exec("cd {$repoPath} && git add .");

        $service = new GitService($repoPath);
        $service->commit('feat: add new file');

        // Verifica se o commit foi criado
        $log = shell_exec("cd {$repoPath} && git log --oneline -1");

        expect($log)->toContain('feat: add new file');

        cleanupTempDir($repoPath);
    });

    it('throws exception when commit fails', function () {
        $repoPath = createTempGitRepo();

        // Tenta commitar sem nada em stage e sem nenhum commit anterior
        $service = new GitService($repoPath);
        $service->commit('feat: this should fail');
    })->throws(RuntimeException::class);

    it('returns null when no tags exist', function () {
        $repoPath = createTempGitRepo();

        file_put_contents("{$repoPath}/file.txt", 'content');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'init'");

        $service = new GitService($repoPath);

        expect($service->getLatestTag())->toBeNull();
        expect($service->getAllTags())->toBe([]);

        cleanupTempDir($repoPath);
    });

    it('returns the latest tag', function () {
        $repoPath = createTempGitRepo();

        file_put_contents("{$repoPath}/file.txt", 'v1');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'init' && git tag v1.0.0");

        file_put_contents("{$repoPath}/file.txt", 'v2');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'second' && git tag v1.1.0");

        $service = new GitService($repoPath);

        expect($service->getLatestTag())->toBe('v1.1.0');

        cleanupTempDir($repoPath);
    });

    it('returns all tags sorted by date', function () {
        $repoPath = createTempGitRepo();

        file_put_contents("{$repoPath}/file.txt", 'v1');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'first' && git tag v1.0.0");
        sleep(1);

        file_put_contents("{$repoPath}/file.txt", 'v2');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'second' && git tag v1.1.0");
        sleep(1);

        file_put_contents("{$repoPath}/file.txt", 'v3');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'third' && git tag v2.0.0");

        $service = new GitService($repoPath);
        $tags = $service->getAllTags();

        expect($tags)->toHaveCount(3);
        expect($tags[0])->toBe('v2.0.0');

        cleanupTempDir($repoPath);
    });

    it('returns commits between two tags', function () {
        $repoPath = createTempGitRepo();

        file_put_contents("{$repoPath}/file.txt", 'v1');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'feat: initial feature' && git tag v1.0.0");

        file_put_contents("{$repoPath}/file.txt", 'v2');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'fix: resolve bug'");

        file_put_contents("{$repoPath}/file2.txt", 'new');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'feat: add second feature'");

        $service = new GitService($repoPath);
        $commits = $service->getCommitsBetween('v1.0.0', 'HEAD');

        expect($commits)->toHaveCount(2);
        expect($commits[0]['message'])->toBe('feat: add second feature');
        expect($commits[1]['message'])->toBe('fix: resolve bug');
    });

    it('returns empty array when no commits between refs', function () {
        $repoPath = createTempGitRepo();

        file_put_contents("{$repoPath}/file.txt", 'v1');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'init' && git tag v1.0.0");

        $service = new GitService($repoPath);

        expect($service->getCommitsBetween('v1.0.0', 'HEAD'))->toBe([]);

        cleanupTempDir($repoPath);
    });

    it('returns the first commit hash', function () {
        $repoPath = createTempGitRepo();

        file_put_contents("{$repoPath}/file.txt", 'first');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'first commit'");

        file_put_contents("{$repoPath}/file.txt", 'second');
        shell_exec("cd {$repoPath} && git add . && git commit -m 'second commit'");

        $service = new GitService($repoPath);
        $firstHash = $service->getFirstCommitHash();

        expect($firstHash)->toBeString()->toHaveLength(40);

        cleanupTempDir($repoPath);
    });

    it('returns the hooks path', function () {
        $repoPath = createTempGitRepo();

        $service = new GitService($repoPath);
        $hooksPath = $service->getHooksPath();

        expect($hooksPath)->toContain('.git/hooks');
        expect(is_dir($hooksPath))->toBeTrue();

        cleanupTempDir($repoPath);
    });

});
