<?php

declare(strict_types=1);

namespace CleanPlugins\Scoper\Tests\Unit\Build;

use CleanPlugins\Scoper\Build\Builder;
use CleanPlugins\Scoper\Console\Reporter;
use CleanPlugins\Scoper\Exception\ScoperException;
use CleanPlugins\Scoper\Support\Filesystem;
use CleanPlugins\Scoper\Support\ProcessRunner;
use CleanPlugins\Scoper\Tests\TestCase;
use ReflectionMethod;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Process\Process;

final class BuilderTest extends TestCase
{
    public function testASnapshotLeftByAnEarlierBuildIsNotReported(): void
    {
        $this->write('.build/snapshot/src/a.php', 'alpha');

        $builder = new Builder($this->config(), new Reporter(new BufferedOutput()), new Filesystem($this->tmp));

        self::assertNull($builder->capturedSnapshot());
    }

    public function testAllowDirtyPackagesADirtyWorkingTree(): void
    {
        putenv('SCOPER_ALLOW_DIRTY=');

        $config = $this->config();
        $this->git('init');
        $this->git('config', 'user.email', 'test@example.com');
        $this->git('config', 'user.name', 'Test');
        $this->write('tracked.txt', 'one');
        $this->git('add', '.');
        $this->git('commit', '-m', 'initial');
        $this->write('tracked.txt', 'two');

        $runner = new ProcessRunner(new BufferedOutput(), $config->logPath());
        $assertClean = new ReflectionMethod(Builder::class, 'assertClean');
        $assertClean->setAccessible(true);

        try {
            $assertClean->invoke(new Builder($config, new Reporter(new BufferedOutput()), new Filesystem($this->tmp)), $runner);
            self::fail('Expected a dirty working tree to fail the release');
        } catch (ScoperException $exception) {
            self::assertStringContainsString('uncommitted changes', $exception->getMessage());
        }

        $output = new BufferedOutput();
        $allowed = new Builder($config, new Reporter($output), new Filesystem($this->tmp), false, false, true);
        $assertClean->invoke($allowed, $runner);
        self::assertStringContainsString('packaging uncommitted changes (--allow-dirty)', $output->fetch());

        putenv('SCOPER_ALLOW_DIRTY=1');
        $fallback = new BufferedOutput();
        $assertClean->invoke(new Builder($config, new Reporter($fallback), new Filesystem($this->tmp)), $runner);
        self::assertStringContainsString('packaging uncommitted changes (SCOPER_ALLOW_DIRTY=1)', $fallback->fetch());

        putenv('SCOPER_ALLOW_DIRTY=');
    }

    private function git(string ...$arguments): void
    {
        (new Process(['git', ...$arguments], $this->tmp))->mustRun();
    }
}
