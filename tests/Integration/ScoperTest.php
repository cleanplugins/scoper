<?php

declare(strict_types=1);

namespace CleanPlugins\Scoper\Tests\Integration;

use CleanPlugins\Scoper\Scope\Scoper;
use CleanPlugins\Scoper\Support\Filesystem;
use CleanPlugins\Scoper\Tests\TestCase;
use Symfony\Component\Process\Process;

final class ScoperTest extends TestCase
{
    public function testScopesVendorNamespacesAndOwnImportsInPlace(): void
    {
        $this->write(
            'build/vendor/acme/library/src/Thing.php',
            <<<'PHP'
            <?php

            namespace Acme\Library;

            class Thing
            {
            }
            PHP
            ,
        );

        $plugin = <<<'PHP'
        <?php

        namespace Fixture\Project;

        use Acme\Library\Thing;

        final class Plugin
        {
            public function thing(): Thing
            {
                return new Thing();
            }
        }
        PHP;

        $this->write('build/src/Plugin.php', $plugin);

        $config = $this->config([
            'prefix' => 'Vendor\\Build',
            'source' => ['src'],
        ]);

        $result = (new Scoper($config, new Filesystem($this->tmp)))->run();

        self::assertSame(1, $result->namespaces);
        self::assertSame(2, $result->filesRewritten);
        self::assertStringContainsString('namespace Vendor\\Build\\Acme\\Library;', $this->read('build/vendor/acme/library/src/Thing.php'));
        self::assertStringContainsString('use Vendor\\Build\\Acme\\Library\\Thing;', $this->read('build/src/Plugin.php'));
        self::assertStringNotContainsString('use Acme\\Library\\Thing;', $this->read('build/src/Plugin.php'));
        self::assertFileExists($config->mapPath());
        self::assertSame($plugin, str_replace('use Vendor\\Build\\Acme\\Library\\Thing;', 'use Acme\\Library\\Thing;', $this->read('build/src/Plugin.php')));
    }

    public function testKeepsTheLocalNameOfARenamedGlobalImport(): void
    {
        $this->write(
            'build/vendor/acme/legacy/src/Legacy_Thing.php',
            <<<'PHP'
            <?php

            class Legacy_Thing
            {
            }

            function legacy_helper(): string
            {
                return '';
            }

            const LEGACY_FLAG = 'flag';
            PHP
            ,
        );

        $this->write(
            'build/vendor/acme/library/src/Thing.php',
            <<<'PHP'
            <?php

            namespace Acme\Library;

            class Thing
            {
            }
            PHP
            ,
        );

        $consumer = <<<'PHP'
        <?php

        namespace Fixture\Project;

        use Acme\Library\Thing;
        use Legacy_Thing;
        use Legacy_Thing as LT;
        use function legacy_helper;
        use const LEGACY_FLAG;

        final class Consumer
        {
            public function make(): Legacy_Thing
            {
                return new Legacy_Thing(legacy_helper());
            }

            public function thing(): Thing
            {
                return new Thing();
            }
        }
        PHP;

        $this->write('build/src/Consumer.php', $consumer);

        $config = $this->config([
            'prefix' => 'Vendor\\Build',
            'source' => ['src'],
        ]);

        $result = (new Scoper($config, new Filesystem($this->tmp)))->run();
        $scoped = $this->read('build/src/Consumer.php');

        self::assertSame(3, $result->globals);
        self::assertStringContainsString('use Vendor\\Build\\Acme\\Library\\Thing;', $scoped);
        self::assertStringContainsString('use Vendor_Build_Legacy_Thing as Legacy_Thing;', $scoped);
        self::assertStringContainsString('use Vendor_Build_Legacy_Thing as LT;', $scoped);
        self::assertStringContainsString('use function vendor_build_legacy_helper as legacy_helper;', $scoped);
        self::assertStringContainsString('use const VENDOR_BUILD_LEGACY_FLAG as LEGACY_FLAG;', $scoped);
        self::assertStringNotContainsString('use Legacy_Thing;', $scoped);

        $legacy = $this->read('build/vendor/acme/legacy/src/Legacy_Thing.php');
        self::assertStringContainsString('class Vendor_Build_Legacy_Thing', $legacy);
        self::assertStringContainsString('function vendor_build_legacy_helper', $legacy);
        self::assertStringContainsString('const VENDOR_BUILD_LEGACY_FLAG', $legacy);

        self::assertSame($consumer, str_replace(
            [
                'use Vendor\\Build\\Acme\\Library\\Thing;',
                'use Vendor_Build_Legacy_Thing as Legacy_Thing;',
                'use Vendor_Build_Legacy_Thing as LT;',
                'use function vendor_build_legacy_helper as legacy_helper;',
                'use const VENDOR_BUILD_LEGACY_FLAG as LEGACY_FLAG;',
            ],
            [
                'use Acme\\Library\\Thing;',
                'use Legacy_Thing;',
                'use Legacy_Thing as LT;',
                'use function legacy_helper;',
                'use const LEGACY_FLAG;',
            ],
            $scoped,
        ));

        $probe = $this->write('runtime-probe.php', <<<'PHP'
        <?php

        require __DIR__ . '/build/vendor/acme/legacy/src/Legacy_Thing.php';
        require __DIR__ . '/build/src/Consumer.php';

        $consumer = new Fixture\Project\Consumer();

        echo get_class($consumer->make());
        PHP);

        $process = new Process([PHP_BINARY, '-d', 'xdebug.mode=off', $probe]);
        $process->run();

        self::assertTrue($process->isSuccessful(), trim($process->getErrorOutput() . "\n" . $process->getOutput()));
        self::assertSame('Vendor_Build_Legacy_Thing', trim($process->getOutput()));
    }

    public function testUnmatchedIgnoreEntriesAreReportedSeparately(): void
    {
        $this->write(
            'build/vendor/acme/library/src/Thing.php',
            <<<'PHP'
            <?php

            namespace Acme\Library;

            class Thing
            {
            }
            PHP
            ,
        );

        $config = $this->config([
            'prefix' => 'Vendor\\Build',
            'source' => ['src'],
            'ignore' => [
                ['type' => 'namespace', 'value' => 'Missing\\Namespace', 'reason' => 'test'],
            ],
        ]);

        $result = (new Scoper($config, new Filesystem($this->tmp)))->run();

        self::assertCount(1, $result->unused);
        self::assertStringContainsString('Missing\\Namespace', $result->unused[0]);
        self::assertSame([], array_values(array_filter($result->warnings, static fn(string $warning): bool => str_contains($warning, 'matched nothing'))));
    }
}
