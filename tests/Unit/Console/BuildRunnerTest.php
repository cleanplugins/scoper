<?php

declare(strict_types=1);

namespace CleanPlugins\Scoper\Tests\Unit\Console;

use CleanPlugins\Scoper\Console\BuildRunner;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;

final class BuildRunnerTest extends TestCase
{
    public function testTheSharedOptionsIncludeAllowDirty(): void
    {
        $command = new Command('scoper:build');
        BuildRunner::configure($command);

        self::assertTrue($command->getDefinition()->hasOption('allow-dirty'));
    }
}
