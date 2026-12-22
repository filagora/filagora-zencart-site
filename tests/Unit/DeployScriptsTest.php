<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class DeployScriptsTest extends TestCase
{
    /**
     * The deploy scripts are for Debian and use GNU tools (`mv -T`, `find -printf`, `realpath -e`, `getent`), and the tests pick
     * functions out with GNU sed's `\|`. On macOS, Homebrew's GNU tools go first on the PATH for this test only, so it
     * behaves the same however it is started, and a Mac without them skips those tests and says what to install.
     */
    private const GNU_TOOLS = ['coreutils', 'findutils', 'gnu-sed'];

    /**
     * @var list<string>
     */
    private array $missingGnuTools = [];

    /**
     * @var array{getenv: string|false, env: string|null, server: string|null}|null
     */
    private ?array $savedPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (PHP_OS_FAMILY !== 'Darwin') {
            return;
        }

        $brew = getenv('HOMEBREW_PREFIX') ?: '/opt/homebrew';
        $dirs = [];

        foreach (self::GNU_TOOLS as $tool) {
            $dir = $brew.'/opt/'.$tool.'/libexec/gnubin';

            if (is_dir($dir)) {
                $dirs[] = $dir;
            } else {
                $this->missingGnuTools[] = $tool;
            }
        }

        if ($this->missingGnuTools !== []) {
            return;
        }

        // macOS has no getent at all. The helper only asks it whether the web group exists, which dscl can answer.
        $dirs[] = $this->fakeBin('getent', '[ "${1:-}" = group ] && [ -n "${2:-}" ] && dscl . -read "/Groups/$2" >/dev/null 2>&1');

        // Symfony Process passes on $_ENV, and getenv() for the names $_SERVER holds, so all three are set.
        $this->savedPath = ['getenv' => getenv('PATH'), 'env' => $_ENV['PATH'] ?? null, 'server' => $_SERVER['PATH'] ?? null];
        $path = implode(':', $dirs).':'.getenv('PATH');
        putenv('PATH='.$path);
        $_ENV['PATH'] = $_SERVER['PATH'] = $path;
    }

    protected function tearDown(): void
    {
        if ($this->savedPath !== null) {
            putenv($this->savedPath['getenv'] === false ? 'PATH' : 'PATH='.$this->savedPath['getenv']);

            if ($this->savedPath['env'] === null) {
                unset($_ENV['PATH']);
            } else {
                $_ENV['PATH'] = $this->savedPath['env'];
            }

            if ($this->savedPath['server'] === null) {
                unset($_SERVER['PATH']);
            } else {
                $_SERVER['PATH'] = $this->savedPath['server'];
            }
        }

        parent::tearDown();
    }

    private function needsGnuTools(): void
    {
        if ($this->missingGnuTools !== []) {
            $this->markTestSkipped('On macOS this needs GNU tools: brew install '.implode(' ', $this->missingGnuTools));
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function scripts(): array
    {
        return [
            'release deploy' => ['scripts/deploy/release_deploy.sh'],
            'rollback' => ['scripts/deploy/rollback_release.sh'],
        ];
    }

    #[DataProvider('scripts')]
    public function test_the_script_parses(string $script): void
    {
        $process = new Process(['bash', '-n', dirname(__DIR__, 2).'/'.$script]);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
    }

    public function test_the_release_script_prunes_only_after_the_web_servers_reload(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/deploy/release_deploy.sh');

        $reload = strpos($script, 'systemctl reload "${DEPLOY_PHP_FPM_SERVICE}"');
        $grace = strpos($script, 'sleep "${DEPLOY_PRUNE_GRACE_SECONDS}"');
        $prune = strpos($script, 'rm -rf "${release_path}"');

        $this->assertNotFalse($reload);
        $this->assertLessThan($grace, $reload);
        $this->assertLessThan($prune, $grace);
    }

    public function test_adoption_is_its_own_opt_in_step_before_migrate(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/deploy/release_deploy.sh');

        $this->assertStringContainsString('DEPLOY_RUN_ADOPT="${DEPLOY_RUN_ADOPT:-0}"', $script);
        $this->assertLessThan(strpos($script, 'php artisan migrate --force'), strpos($script, 'php artisan filagora:adopt --dry-run'));
    }

    public function test_the_environment_check_runs_before_the_switch_and_the_smoke_check_before_pruning(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/deploy/release_deploy.sh');

        $envCheck = strpos($script, "\ncheck_environment_file\n");
        $switch = strpos($script, 'mv -Tf "${STAGING_LINK}" "${CURRENT_LINK}"');
        $smoke = strpos($script, 'smoke_check_urls "${DEPLOY_SMOKE_URLS}"');
        $prune = strpos($script, 'rm -rf "${release_path}"');

        $this->assertNotFalse($envCheck);
        $this->assertLessThan($switch, $envCheck);
        $this->assertLessThan($prune, $smoke);
        $this->assertGreaterThan($switch, $smoke);
    }

    /**
     * @param  array<string, string>  $env
     */
    private function runShellFunction(string $function, string $call, string $path, array $env = []): Process
    {
        $script = dirname(__DIR__, 2).'/scripts/deploy/release_deploy.sh';
        $process = new Process(['bash', '-c', 'set -euo pipefail; source <(sed -n "/^'.$function.'()/,/^}/p" '.escapeshellarg($script).'); '.$call], null, ['PATH' => $path] + $env);
        $process->setTimeout(30);
        $process->run();

        return $process;
    }

    private function fakeBin(string $name, string $body): string
    {
        $dir = sys_get_temp_dir().'/deploy-bin-'.bin2hex(random_bytes(6));
        mkdir($dir, 0777, true);
        file_put_contents($dir.'/'.$name, "#!/usr/bin/env bash\n".$body."\n");
        chmod($dir.'/'.$name, 0755);

        return $dir;
    }

    public function test_a_failing_smoke_url_fails_the_check_and_a_passing_one_succeeds(): void
    {
        $failing = $this->fakeBin('curl', 'exit 22');
        $passing = $this->fakeBin('curl', 'exit 0');
        $env = ['DEPLOY_SMOKE_RESOLVE' => '', 'DEPLOY_SMOKE_RETRIES' => '2', 'DEPLOY_SMOKE_INTERVAL_SECONDS' => '0'];
        $call = 'DEPLOY_SMOKE_RESOLVE="" DEPLOY_SMOKE_RETRIES=2 DEPLOY_SMOKE_INTERVAL_SECONDS=0 smoke_check_urls "https://a.test/up, https://b.test/up"';

        $this->assertSame(1, $this->runShellFunction('smoke_check_urls', $call, $failing.':'.getenv('PATH'), $env)->getExitCode());

        $ok = $this->runShellFunction('smoke_check_urls', $call, $passing.':'.getenv('PATH'), $env);
        $this->assertSame(0, $ok->getExitCode(), $ok->getErrorOutput());
        $this->assertStringContainsString('Smoke check passed: https://b.test/up', $ok->getOutput());
    }

    public function test_the_deploy_refuses_a_host_that_is_not_the_expected_one(): void
    {
        // Built from parts: the leak scan rejects an IPv4 literal anywhere in the repository.
        $own = implode('.', [10, 0, 0, 5]);
        $other = implode('.', [203, 0, 113, 9]);
        $absent = implode('.', [198, 51, 100, 1]);

        $bin = $this->fakeBin('hostname', 'if [ "${1:-}" = "-I" ]; then echo "'.$own.' '.$other.'"; else echo box-a; fi');
        $path = $bin.':'.getenv('PATH');
        $run = fn (string $vars): Process => $this->runShellFunction('assert_deploy_target', $vars.' assert_deploy_target', $path);

        $this->assertSame(0, $run('DEPLOY_EXPECTED_HOSTNAME= DEPLOY_FORBIDDEN_ADDRESSES=')->getExitCode());
        $this->assertSame(0, $run('DEPLOY_EXPECTED_HOSTNAME=box-a DEPLOY_FORBIDDEN_ADDRESSES='.$absent)->getExitCode());
        $this->assertSame(1, $run('DEPLOY_EXPECTED_HOSTNAME=box-b DEPLOY_FORBIDDEN_ADDRESSES=')->getExitCode());
        $this->assertSame(1, $run('DEPLOY_EXPECTED_HOSTNAME= DEPLOY_FORBIDDEN_ADDRESSES="'.$absent.', '.$other.'"')->getExitCode());
    }

    public function test_a_refused_host_is_not_described_in_the_public_log(): void
    {
        $own = implode('.', [203, 0, 113, 9]);

        $bin = $this->fakeBin('hostname', 'if [ "${1:-}" = "-I" ]; then echo "'.$own.'"; else echo box-a; fi');
        $path = $bin.':'.getenv('PATH');

        foreach (['DEPLOY_EXPECTED_HOSTNAME=box-b DEPLOY_FORBIDDEN_ADDRESSES=', 'DEPLOY_EXPECTED_HOSTNAME= DEPLOY_FORBIDDEN_ADDRESSES='.$own] as $vars) {
            $process = $this->runShellFunction('assert_deploy_target', $vars.' assert_deploy_target', $path);
            $output = $process->getOutput().$process->getErrorOutput();

            $this->assertSame(1, $process->getExitCode());
            $this->assertStringContainsString('Refusing to deploy', $output);
            $this->assertStringNotContainsString($own, $output);
            $this->assertStringNotContainsString('box-a', $output);
            $this->assertStringNotContainsString('box-b', $output);
        }
    }

    /**
     * Actions prints each step's environment into the run log, which is public here. It masks
     * secrets there and nothing else.
     */
    #[DataProvider('hostDetails')]
    public function test_a_host_detail_comes_from_a_secret(string $name): void
    {
        $workflow = (string) file_get_contents(dirname(__DIR__, 2).'/.github/workflows/deploy.yml');

        $this->assertStringContainsString('secrets.'.$name.' ', $workflow);
        $this->assertStringNotContainsString('vars.'.$name.' ', $workflow);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function hostDetails(): array
    {
        $names = [
            'DEPLOY_PATH', 'DEPLOY_SHARED_ENV_PATH', 'DEPLOY_EXPECTED_HOSTNAME', 'DEPLOY_FORBIDDEN_ADDRESSES',
            'DEPLOY_SMOKE_URLS', 'DEPLOY_SMOKE_RESOLVE', 'DEPLOY_SCHEDULER_SERVICE', 'DEPLOY_QUEUE_WORKER_SERVICES', 'DEPLOY_PRIVILEGED_HELPER',
            'DEPLOY_NIGHTWATCH_SERVICE',
        ];

        return array_combine($names, array_map(fn (string $name): array => [$name], $names));
    }

    public function test_the_host_guard_is_called_after_its_settings_have_defaults(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/deploy/release_deploy.sh');

        $call = strpos($script, "\nassert_deploy_target\n");

        $this->assertNotFalse($call);
        $this->assertGreaterThan(strpos($script, 'DEPLOY_EXPECTED_HOSTNAME="${DEPLOY_EXPECTED_HOSTNAME:-}"'), $call);
        $this->assertGreaterThan(strpos($script, 'DEPLOY_FORBIDDEN_ADDRESSES="${DEPLOY_FORBIDDEN_ADDRESSES:-}"'), $call);
    }

    public function test_the_environment_check_warns_by_default_and_fails_only_when_strict(): void
    {
        $php = $this->fakeBin('php', 'exit 1');
        $path = $php.':'.getenv('PATH');

        $warn = $this->runShellFunction('check_environment_file', 'DEPLOY_ENV_CHECK=warn DEPLOY_SHARED_ENV_PATH=/x check_environment_file', $path);
        $this->assertSame(0, $warn->getExitCode(), $warn->getErrorOutput());
        $this->assertStringContainsString('continuing deploy', $warn->getErrorOutput());

        $strict = $this->runShellFunction('check_environment_file', 'DEPLOY_ENV_CHECK=strict DEPLOY_SHARED_ENV_PATH=/x check_environment_file', $path);
        $this->assertSame(1, $strict->getExitCode());

        $off = $this->runShellFunction('check_environment_file', 'DEPLOY_ENV_CHECK=off DEPLOY_SHARED_ENV_PATH=/x check_environment_file', $path);
        $this->assertSame(0, $off->getExitCode());
    }

    public function test_the_default_acl_check_accepts_a_large_listing_without_a_false_missing_error(): void
    {
        $dir = sys_get_temp_dir().'/acl-check-'.bin2hex(random_bytes(6));
        mkdir($dir.'/bin', 0777, true);
        file_put_contents($dir.'/bin/getfacl', "#!/usr/bin/env bash\necho 'default:group:www-data:rwx'\nfor i in \$(seq 1 80000); do echo \"default:user:u\$i:rwx\"; done\necho 'default:mask::rwx'\n");
        file_put_contents($dir.'/bin/setfacl', "#!/usr/bin/env bash\nexit 0\n");
        chmod($dir.'/bin/getfacl', 0755);
        chmod($dir.'/bin/setfacl', 0755);

        $script = dirname(__DIR__, 2).'/scripts/deploy/release_deploy.sh';
        $process = new Process(['bash', '-c', 'set -euo pipefail; source <(sed -n "/^assert_default_group_acl()/,/^}/p" '.escapeshellarg($script).'); assert_default_group_acl /tmp www-data'], null, ['PATH' => $dir.'/bin:'.getenv('PATH')]);
        $process->setTimeout(30);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
    }

    /**
     * A tree like a release: a code cache with a secret-bearing config file, and the shared storage.
     *
     * @return array{string, string, string} the root, a fake bin directory whose sudo runs its arguments, and the current group
     */
    private function permissionTree(): array
    {
        $root = sys_get_temp_dir().'/deploy-perms-'.bin2hex(random_bytes(6));
        mkdir($root.'/cache', 0777, true);
        mkdir($root.'/storage/app/private', 0777, true);
        file_put_contents($root.'/cache/config.php', '<?php return [];');
        file_put_contents($root.'/storage/app/private/file.txt', 'x');
        chmod($root.'/cache', 0777);
        chmod($root.'/cache/config.php', 0666);
        chmod($root.'/storage/app/private/file.txt', 0666);

        $bin = $this->fakeBin('sudo', 'if [ "${1:-}" = "-n" ]; then shift; fi; exec "$@"');
        $group = trim((string) shell_exec('id -gn'));

        return [$root, $bin, $group];
    }

    private function modeOf(string $path): string
    {
        return substr(sprintf('%o', fileperms($path)), -3);
    }

    public function test_the_code_cache_is_readable_by_the_web_group_and_writable_by_nobody_else(): void
    {
        $this->needsGnuTools();
        [$root, $bin, $group] = $this->permissionTree();
        $path = $bin.':'.getenv('PATH');

        $lock = $this->runShellFunction('\(run_privileged\|lock_code_cache\)', 'lock_code_cache '.escapeshellarg($root.'/cache').' '.escapeshellarg($group), $path);
        $this->assertSame(0, $lock->getExitCode(), $lock->getErrorOutput());
        $this->assertSame('750', $this->modeOf($root.'/cache'));
        $this->assertSame('640', $this->modeOf($root.'/cache/config.php'));

        $script = dirname(__DIR__, 2).'/scripts/deploy/release_deploy.sh';
        $check = new Process(['bash', '-c', 'set -euo pipefail; source <(sed -n "/^assert_group_cannot_write()/,/^}/p" '.escapeshellarg($script).'); assert_group_cannot_write '.escapeshellarg($root.'/cache')]);
        $check->run();
        $this->assertSame(0, $check->getExitCode(), $check->getErrorOutput());

        chmod($root.'/cache', 0770);
        $check->run();
        $this->assertSame(1, $check->getExitCode());
    }

    public function test_storage_is_private_and_public_assets_stay_readable(): void
    {
        $this->needsGnuTools();
        [$root, $bin, $group] = $this->permissionTree();
        $path = $bin.':'.getenv('PATH');

        $private = $this->runShellFunction('\(run_privileged\|apply_group_permissions_if_owned\|normalize_runtime_permissions\)', 'normalize_runtime_permissions '.escapeshellarg($root.'/storage').' '.escapeshellarg($group), $path);
        $this->assertSame(0, $private->getExitCode(), $private->getErrorOutput());
        // With ACLs the group digit shows the ACL mask, so what matters is that "other" has nothing.
        $this->assertSame('0', substr($this->modeOf($root.'/storage/app/private'), -1));
        $this->assertSame('0', substr($this->modeOf($root.'/storage/app/private/file.txt'), -1));

        $public = $this->runShellFunction('\(run_privileged\|apply_group_permissions_if_owned\|normalize_runtime_permissions\)', 'normalize_runtime_permissions '.escapeshellarg($root.'/storage').' '.escapeshellarg($group).' 2775 664', $path);
        $this->assertSame(0, $public->getExitCode(), $public->getErrorOutput());
        $this->assertSame('4', substr($this->modeOf($root.'/storage/app/private/file.txt'), -1));
    }

    public function test_the_code_cache_is_locked_before_artisan_runs_and_the_config_is_closed_at_once(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2).'/scripts/deploy/release_deploy.sh');

        $lock = strpos($script, 'lock_code_cache "${NEW_RELEASE_DIR}/bootstrap/cache"');
        $firstArtisan = strpos($script, 'php artisan optimize:clear');
        $configCache = strpos($script, 'php artisan config:cache');
        $closed = strpos($script, "chmod 640 {} +\nphp artisan route:cache");

        $this->assertNotFalse($lock);
        $this->assertLessThan($firstArtisan, $lock);
        $this->assertNotFalse($closed);
        $this->assertGreaterThan($configCache, $closed);
        $this->assertStringNotContainsString('normalize_runtime_permissions "${NEW_RELEASE_DIR}/bootstrap/cache"', $script);
        $this->assertStringNotContainsString('normalize_runtime_permissions "${CURRENT_LINK}/bootstrap/cache"', $script);
        $this->assertStringContainsString("chmod 640 {} + 2>/dev/null || true\n  rm -f \"\${STAGING_LINK}\"", $script);
    }

    /**
     * Runs the rollback script against a release tree, with a `php` that records each artisan call and behaves like
     * the cache commands do, and a `sudo` that does nothing.
     *
     * @return array{Process, string, list<string>} the run, the deploy path and the artisan calls in order
     */
    private function rollBack(string $failing = '', string $releaseId = 'r1'): array
    {
        $this->needsGnuTools();
        $root = sys_get_temp_dir().'/rollback-'.bin2hex(random_bytes(6));

        foreach (['r1', 'r2'] as $release) {
            mkdir($root.'/releases/'.$release.'/bootstrap/cache', 0777, true);
            file_put_contents($root.'/releases/'.$release.'/artisan', '<?php');

            foreach (['config.php', 'packages.php', 'services.php'] as $file) {
                file_put_contents($root.'/releases/'.$release.'/bootstrap/cache/'.$file, '<?php return [];');
            }
        }

        symlink($root.'/releases/r2', $root.'/current');

        $log = $root.'.calls';
        $bin = $this->fakeBin('php', implode("\n", [
            'echo "$2" >> '.escapeshellarg($log),
            'if [ "$2" = "about" ]; then echo "mode:$(stat -c %a bootstrap/cache/config.php)" >> '.escapeshellarg($log).'; fi',
            'if [ "$2" = "optimize" ]; then umask 000; echo "<?php" > bootstrap/cache/config.php; echo "<?php" > bootstrap/cache/routes-v7.php; fi',
            'if [ "$2" = "optimize:clear" ]; then rm -f bootstrap/cache/*.php; fi',
            'if [ "$2" = "clear-compiled" ]; then rm -f bootstrap/cache/packages.php bootstrap/cache/services.php; fi',
            'if [ "$2" = "'.$failing.'" ]; then exit 1; fi',
        ]));
        file_put_contents($bin.'/sudo', "#!/usr/bin/env bash\nexit 0\n");
        chmod($bin.'/sudo', 0755);

        $process = new Process(['bash', dirname(__DIR__, 2).'/scripts/deploy/rollback_release.sh'], null, [
            'PATH' => $bin.':'.getenv('PATH'),
            'DEPLOY_BASE_PATH' => $root,
            'RELEASE_ID' => $releaseId,
            'DEPLOY_QUEUE_WORKER_SERVICES' => '',
        ]);
        $process->setTimeout(30);
        $process->run();

        return [$process, $root, is_file($log) ? (file($log, FILE_IGNORE_NEW_LINES) ?: []) : []];
    }

    public function test_a_rollback_leaves_the_release_with_rebuilt_and_private_caches(): void
    {
        [$process, $root] = $this->rollBack();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $this->assertSame($root.'/releases/r1', readlink($root.'/current'));

        // The web user cannot write the code cache, so whatever is missing from it stays missing and every request fails.
        foreach (['config.php', 'routes-v7.php', 'packages.php', 'services.php'] as $file) {
            $this->assertFileExists($root.'/releases/r1/bootstrap/cache/'.$file);
            $this->assertSame('640', $this->modeOf($root.'/releases/r1/bootstrap/cache/'.$file));
        }
    }

    public function test_a_rollback_signals_the_workers_after_it_has_cleared_the_cache(): void
    {
        [, , $calls] = $this->rollBack();

        $restart = array_search('queue:restart', $calls, true);

        $this->assertNotFalse($restart);
        $this->assertContains('cache:clear', $calls);
        $this->assertLessThan($restart, array_search('cache:clear', $calls, true));
        $this->assertNotContains('optimize:clear', $calls);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function stepsBeforeTheSwitch(): array
    {
        return ['building the caches' => ['optimize'], 'booting the release' => ['about']];
    }

    #[DataProvider('stepsBeforeTheSwitch')]
    public function test_a_rollback_that_fails_before_the_switch_leaves_the_current_release_in_place(string $step): void
    {
        [$process, $root, $calls] = $this->rollBack(failing: $step);

        $this->assertNotSame(0, $process->getExitCode());
        $this->assertSame($root.'/releases/r2', readlink($root.'/current'));
        $this->assertNotContains('queue:restart', $calls);
        // Whatever was written holds the secrets, so it is closed even though the run failed.
        $this->assertSame('640', $this->modeOf($root.'/releases/r1/bootstrap/cache/config.php'));
    }

    public function test_a_rollback_closes_the_cached_settings_before_the_release_goes_live(): void
    {
        [, , $calls] = $this->rollBack();

        $this->assertContains('mode:640', $calls);
    }

    public function test_a_rollback_finishes_when_the_application_cache_cannot_be_cleared(): void
    {
        [$process, , $calls] = $this->rollBack(failing: 'cache:clear');

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $this->assertContains('queue:restart', $calls);
        $this->assertStringContainsString('the application cache was not cleared', $process->getErrorOutput());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notReleaseNames(): array
    {
        return ['the current link' => ['../current'], 'the parent' => ['..'], 'the releases folder' => ['.'], 'a path' => ['r1/../r2']];
    }

    #[DataProvider('notReleaseNames')]
    public function test_a_rollback_refuses_anything_but_a_release_name(string $releaseId): void
    {
        [$process, $root, $calls] = $this->rollBack(releaseId: $releaseId);

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('Not a release name', $process->getErrorOutput());
        $this->assertSame($root.'/releases/r2', readlink($root.'/current'));
        $this->assertSame([], $calls);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function workflows(): array
    {
        return [
            'deploy' => ['.github/workflows/deploy.yml'],
            'ci' => ['.github/workflows/ci.yml'],
        ];
    }

    #[DataProvider('workflows')]
    public function test_every_action_is_pinned(string $workflow): void
    {
        $text = (string) file_get_contents(dirname(__DIR__, 2).'/'.$workflow);

        preg_match_all('/^\s*(?:-\s+)?uses:\s*(\S+)/m', $text, $found);

        $this->assertNotEmpty($found[1]);

        foreach ($found[1] as $reference) {
            // The shared workflows are pinned by a tag of filagora-shared that its tag ruleset keeps from moving.
            $pattern = str_starts_with($reference, 'filagora/filagora-shared/') ? '/@workflows-v\d+$/' : '/@[0-9a-f]{40}$/';

            $this->assertMatchesRegularExpression($pattern, $reference, $reference.' is not pinned');
        }
    }

    public function test_the_package_job_does_not_run_install_scripts(): void
    {
        $workflow = (string) file_get_contents(dirname(__DIR__, 2).'/.github/workflows/deploy.yml');

        $this->assertStringContainsString('npm ci --ignore-scripts', $workflow);
        $this->assertDoesNotMatchRegularExpression('/npm ci\s*$/m', $workflow);
    }

    public function test_dependabot_watches_the_actions_and_the_front_end_packages(): void
    {
        $config = (string) file_get_contents(dirname(__DIR__, 2).'/.github/dependabot.yml');

        foreach (['composer', 'github-actions', 'npm'] as $ecosystem) {
            $this->assertStringContainsString('package-ecosystem: '.$ecosystem, $config);
        }
    }

    /**
     * A site as the helper sees it: a deploy path with a current and an older release, and its settings file.
     *
     * @return array{string, string, string} the deploy path, the settings file and the current group
     */
    private function helperSite(): array
    {
        $this->needsGnuTools();
        $root = sys_get_temp_dir().'/helper-site-'.bin2hex(random_bytes(6));
        mkdir($root.'/shared/storage/app', 0777, true);
        mkdir($root.'/releases/r1/bootstrap/cache', 0777, true);
        mkdir($root.'/releases/r1/public/js', 0777, true);
        mkdir($root.'/releases/r2/bootstrap/cache', 0777, true);
        file_put_contents($root.'/releases/r1/bootstrap/cache/config.php', '<?php return [];');
        file_put_contents($root.'/shared/storage/app/file.txt', 'x');
        symlink($root.'/releases/r2', $root.'/current');
        $group = trim((string) shell_exec('id -gn'));
        file_put_contents($root.'.conf', "DEPLOY_PATH={$root}\nDEPLOY_WEB_GROUP={$group}\n");

        return [$root, $root.'.conf', $group];
    }

    /**
     * @param  list<string>  $arguments
     */
    private function helper(string $conf, array $arguments): Process
    {
        $process = new Process([dirname(__DIR__, 2).'/scripts/deploy/host/filagora-deploy-helper', ...$arguments], null, ['FILAGORA_DEPLOY_CONF' => $conf]);
        $process->setTimeout(30);
        $process->run();

        return $process;
    }

    public function test_the_helper_sets_modes_only_on_the_paths_it_is_for(): void
    {
        [$root, $conf] = $this->helperSite();

        $this->assertSame(0, $this->helper($conf, ['permissions', 'code-cache', $root.'/releases/r1/bootstrap/cache'])->getExitCode());
        $this->assertSame('750', $this->modeOf($root.'/releases/r1/bootstrap/cache'));
        $this->assertSame('640', $this->modeOf($root.'/releases/r1/bootstrap/cache/config.php'));

        $this->assertSame(0, $this->helper($conf, ['permissions', 'private', $root.'/shared/storage'])->getExitCode());
        $this->assertSame('0', substr($this->modeOf($root.'/shared/storage/app/file.txt'), -1));

        $this->assertSame(0, $this->helper($conf, ['permissions', 'public', $root.'/releases/r1/public/js'])->getExitCode());
        $this->assertSame('5', substr($this->modeOf($root.'/releases/r1/public/js'), -1));
    }

    public function test_the_helper_refuses_a_path_or_a_set_it_is_not_for(): void
    {
        [$root, $conf] = $this->helperSite();
        $outside = sys_get_temp_dir().'/helper-outside-'.bin2hex(random_bytes(6));
        mkdir($outside);
        chmod($outside, 0755);
        symlink($outside, $root.'/shared/storage/escape');

        $refused = [
            ['permissions', 'private', $outside],
            ['permissions', 'private', $root.'/releases/r1/bootstrap/cache'],
            ['permissions', 'code-cache', $root.'/shared/storage'],
            ['permissions', 'code-cache', $root.'/shared/storage/../releases/r1/bootstrap/cache x'],
            ['permissions', 'private', $root.'/shared/storage/escape'],
            ['permissions', 'private', $root.'/shared/storage/../../'],
            ['permissions', 'anything', $root.'/shared/storage'],
            ['prune', $outside],
            ['prune', $root.'/releases/../shared'],
            ['prune', $root.'/releases/r2'],
            ['prune', $root.'/releases'],
            ['rm', '-rf', '/'],
            [],
        ];

        foreach ($refused as $arguments) {
            $this->assertSame(1, $this->helper($conf, $arguments)->getExitCode(), implode(' ', $arguments));
        }

        $this->assertSame('755', $this->modeOf($outside), 'a symlink in storage was followed');
        $this->assertDirectoryExists($root.'/releases/r2');
        $this->assertDirectoryExists($root.'/shared');
    }

    public function test_the_helper_prunes_an_old_release_and_never_the_current_one(): void
    {
        [$root, $conf] = $this->helperSite();

        $this->assertSame(0, $this->helper($conf, ['prune', $root.'/releases/r1'])->getExitCode());
        $this->assertDirectoryDoesNotExist($root.'/releases/r1');
        $this->assertSame(1, $this->helper($conf, ['prune', $root.'/releases/r2'])->getExitCode());
        $this->assertDirectoryExists($root.'/releases/r2');
    }

    public function test_the_deploy_goes_through_the_helper_when_it_is_set(): void
    {
        [$root, $conf, $group] = $this->helperSite();
        $log = $root.'.calls';
        $helper = $this->fakeBin('helper', 'echo "$@" >> '.escapeshellarg($log));
        $path = $this->fakeBin('sudo', 'if [ "${1:-}" = "-n" ]; then shift; fi; exec "$@"').':'.getenv('PATH');
        $env = ['DEPLOY_PRIVILEGED_HELPER' => $helper.'/helper'];

        $this->runShellFunction('\\(run_privileged\\|lock_code_cache\\)', 'lock_code_cache '.escapeshellarg($root.'/releases/r1/bootstrap/cache').' '.escapeshellarg($group), $path, $env);
        $this->runShellFunction('\\(run_privileged\\|apply_group_permissions_if_owned\\|normalize_runtime_permissions\\)', 'normalize_runtime_permissions '.escapeshellarg($root.'/shared/storage').' '.escapeshellarg($group), $path, $env);

        $calls = (string) file_get_contents($log);
        $this->assertStringContainsString('permissions code-cache '.$root.'/releases/r1/bootstrap/cache', $calls);
        $this->assertStringContainsString('permissions private '.$root.'/shared/storage', $calls);
    }
}
