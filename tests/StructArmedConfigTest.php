<?php

declare(strict_types=1);

namespace WyriHaximus\Tests\StructArmed;

use Boundwize\StructArmed\Analyser\Analyser;
use Boundwize\StructArmed\Rule\RuleViolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WyriHaximus\StructArmed\ProjectArchitecture;
use WyriHaximus\StructArmed\StructArmedConfig;

use function array_intersect_key;
use function array_map;
use function chdir;
use function file_put_contents;
use function getcwd;
use function implode;
use function iterator_to_array;
use function mkdir;
use function range;
use function rmdir;
use function sort;
use function str_repeat;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

final class StructArmedConfigTest extends TestCase
{
    /** @return iterable<string, array{string, list<string>}> */
    public static function provideSources(): iterable
    {
        yield 'method with a complexity of 15' => [self::method(str_repeat('if ($a) {} ', 14)), []];
        yield 'method with a complexity of 16' => [self::method(str_repeat('if ($a) {} ', 15)), ['kiss.method.max_cyclomatic_complexity']];
        yield 'method body of 100 lines' => [self::method('$a;' . str_repeat("\n", 99) . '$a;'), []];
        yield 'method body of 101 lines' => [self::method('$a;' . str_repeat("\n", 100) . '$a;'), ['kiss.method.max_length']];
        yield 'method with 7 parameters' => ['final class A { public function a(' . self::parameters(7) . ') {} }', []];
        yield 'method with 8 parameters' => ['final class A { public function a(' . self::parameters(8) . ') {} }', ['kiss.method.max_parameter_count']];
        yield 'constructor with 7 parameters' => ['final class A { public function __construct(' . self::parameters(7) . ') {} }', []];
        yield 'constructor with 8 parameters' => ['final class A { public function __construct(' . self::parameters(8) . ') {} }', ['kiss.method.max_parameter_count']];
        yield 'method nested 4 deep' => [self::method(str_repeat('if ($a) {', 4) . str_repeat('}', 4)), []];
        yield 'method nested 5 deep' => [self::method(str_repeat('if ($a) {', 5) . str_repeat('}', 5)), ['kiss.method.max_nesting_depth']];
        yield 'class exposing 20 methods' => ['final class A {' . self::methods(20, '{}') . '}', []];
        yield 'class exposing 21 methods' => ['final class A {' . self::methods(21, '{}') . '}', ['solid.class.max_exposed_method_count']];
        yield 'interface with 7 methods' => ['interface A {' . self::methods(7, ';') . '}', []];
        yield 'interface with 8 methods' => ['interface A {' . self::methods(8, ';') . '}', ['solid.interface.max_method_count']];
        yield 'implementation keeping a parameter name' => ['interface A { public function a($a); } final class B implements A { public function a($a) {} }', []];
        yield 'implementation renaming a parameter' => ['interface A { public function a($a); } final class B implements A { public function a($b) {} }', ['solid.method.must_preserve_parameter_names']];
        yield 'class that could be final' => ['class A {}', []];
    }

    /** @param list<string> $expectedRuleKeys */
    #[Test]
    #[DataProvider('provideSources')]
    public function package(string $source, array $expectedRuleKeys): void
    {
        $packageRoot = sys_get_temp_dir() . '/structarmed-config-' . uniqid('', true);
        mkdir($packageRoot . '/src', 0777, true);
        file_put_contents($packageRoot . '/src/source.php', '<?php namespace App; ' . $source);

        try {
            self::assertSame(
                $expectedRuleKeys,
                array_map(
                    static fn (RuleViolation $violation): string => $violation->ruleKey,
                    iterator_to_array(new Analyser($packageRoot)->analyse(StructArmedConfig::package()), false),
                ),
            );
        } finally {
            unlink($packageRoot . '/src/source.php');
            rmdir($packageRoot . '/src');
            rmdir($packageRoot);
        }
    }

    /** @return iterable<string, array{string, list<ProjectArchitecture>, list<string>}> The fixture to take `composer.json` from, the architecture, and the violations on top of those every project gets */
    public static function provideProjects(): iterable
    {
        $mammatus            = [
            'source.may_not_depend_on_entry_point: Class [App\Application\Scheduler] must not depend on entry point [App\Application\SyncBuilds]: send it work, or move what both need to another class',
            'source.must_name_crons_after_what_they_do: Class [App\Application\CleanUpCron] implementing [Mammatus\Cron\Contracts\Action] must have a name like [SyncBuilds], matching /(?<!Cron)$/',
            'source.must_name_workers_after_who_does_the_work: Class [App\Application\ResizeWorker] implementing [Mammatus\Queue\Contracts\Worker] must have a name like [DirectoryResolver], matching /(?<!Work|Consum|Handl)[eo]r$/',
            'source.must_pair_consumer_with_worker: Class [App\Application\Resizer] must carry #[Mammatus\Queue\Attributes\Consumer] and implement [Mammatus\Queue\Contracts\Worker], or neither',
            'source.must_pair_cron_with_action: Class [App\Application\Orphan] must carry #[Mammatus\Cron\Attributes\Cron] and implement [Mammatus\Cron\Contracts\Action], or neither',
        ];
        $mammatusInHexagon   = [
            ...$mammatus,
            'infrastructure.may_not_contain_crons: Class [App\Infrastructure\PurgeCache] must not implement interface [Mammatus\Cron\Contracts\Action]',
            'infrastructure.may_not_contain_messages: Class [App\Infrastructure\WarmCache] must not implement interface [Mammatus\Queue\Contracts\Work]',
            'infrastructure.may_not_contain_workers: Class [App\Infrastructure\CacheWarmer] must not implement interface [Mammatus\Queue\Contracts\Worker]',
        ];
        $mammatusNotRequired = [
            'application.may_only_reach_out_through_ports: Class [App\Application\BuildPreparer] in layer [Application] must not use [Mammatus\Kubernetes\Attributes\SplitOut]',
            'application.may_only_reach_out_through_ports: Class [App\Application\CleanUpCron] in layer [Application] must not use [Mammatus\Cron\Attributes\Cron]',
            'application.may_only_reach_out_through_ports: Class [App\Application\Orphan] in layer [Application] must not use [Mammatus\Cron\Attributes\Cron]',
            'application.may_only_reach_out_through_ports: Class [App\Application\RefreshBuilds] in layer [Application] must not use [Mammatus\Cron\Attributes\Cron]',
            'application.may_only_reach_out_through_ports: Class [App\Application\ResizeWorker] in layer [Application] must not use [Mammatus\Queue\Attributes\Consumer]',
            'application.may_only_reach_out_through_ports: Class [App\Application\Resizer] in layer [Application] must not use [Mammatus\Queue\Contracts\Worker]',
            'application.may_only_reach_out_through_ports: Class [App\Application\SyncBuilds] in layer [Application] must not use [Mammatus\Cron\Attributes\Cron]',
        ];
        $hexagonal           = [
            'application.may_only_reach_out_through_ports: Class [App\Application\BuildFetcher] in layer [Application] must not use [App\Infrastructure\HttpLatestBuilds]',
            'application.may_only_reach_out_through_ports: Class [App\Application\PrepareBuild] in layer [Application] must not use [App\Domain\Build]',
            'application.may_only_reach_out_through_ports: Interface [App\Application\LatestBuilds] in layer [Application] must not use [App\Domain\Build]',
            'source.must_be_in_a_layer: Class [App\Domain\Download] in layer [Elsewhere] must not use [React\Http\Browser]',
            'source.must_be_in_a_layer: Class [App\Kernel] in layer [Elsewhere] must not use [App\Infrastructure\HttpLatestBuilds]',
        ];
        $DDD                 = ['domain.may_only_use_itself: Class [App\Domain\Download] in layer [Domain] must not use [React\Http\Browser]'];
        $hexagonalWithDDD    = [
            ...$DDD,
            'application.may_only_reach_out_through_ports: Class [App\Application\BuildFetcher] in layer [Application] must not use [App\Infrastructure\HttpLatestBuilds]',
            'source.must_be_in_a_layer: Class [App\Kernel] in layer [Elsewhere] must not use [App\Infrastructure\HttpLatestBuilds]',
        ];

        yield 'default' => ['App', [], [...$hexagonalWithDDD, ...$mammatusInHexagon]];
        yield 'hexagonal with DDD' => ['App', [ProjectArchitecture::HexagonalWithDDD], [...$hexagonalWithDDD, ...$mammatusInHexagon]];
        yield 'hexagonal' => ['App', [ProjectArchitecture::Hexagonal], [...$hexagonal, ...$mammatusInHexagon]];
        yield 'DDD' => ['App', [ProjectArchitecture::DDD], [...$DDD, ...$mammatus]];
        yield 'default without Mammatus' => [
            'WithoutMammatus',
            [],
            [
                ...$hexagonalWithDDD,
                ...$mammatusNotRequired,
                'application.may_only_reach_out_through_ports: Class [App\Application\PrepareBuild] in layer [Application] must not use [Mammatus\Queue\Contracts\Work]',
            ],
        ];

        yield 'hexagonal without Mammatus' => ['WithoutMammatus', [ProjectArchitecture::Hexagonal], [...$hexagonal, ...$mammatusNotRequired]];
        yield 'DDD without Mammatus' => ['WithoutMammatus', [ProjectArchitecture::DDD], $DDD];
    }

    /**
     * @param list<ProjectArchitecture> $arguments
     * @param list<string>              $expectedViolations
     */
    #[Test]
    #[DataProvider('provideProjects')]
    public function project(string $composerJsonFixture, array $arguments, array $expectedViolations): void
    {
        $expectedViolations = [
            ...$expectedViolations,
            'source.may_not_call_assert: Class [App\Infrastructure\Environment] must not call function [assert()]',
            'source.may_not_call_getenv: Class [App\Infrastructure\Environment] must not call function [getenv()]',
            'source.may_not_contain_proxies: Class [App\Application\RefreshBuilds] must do more than pass its calls on to [App\Application\Builds], which can take its place',
            'source.may_not_exit: Class [App\Infrastructure\Environment] must not use language construct [exit]',
            'source.may_not_use_superglobals: Class [App\Infrastructure\Environment] must not access superglobals directly ($_SERVER)',
            'source.must_match_psr4: Class [App\Elsewhere\Misplaced] must match PSR-4 class [App\Domain\Misplaced]',
            'tests.may_not_call_assert: Class [App\Tests\BuildCase] must not call function [assert()]',
            'tests.may_not_extend_phpunit: Class [App\Tests\BuildCase] must not extend class [PHPUnit\Framework\TestCase]',
            'tests.must_match_psr4: Class [App\Tests\Elsewhere\Misplaced] must match PSR-4 class [App\Tests\Misplaced]',
        ];
        sort($expectedViolations);

        $workingDirectory = (string) getcwd();
        chdir(__DIR__ . '/Fixtures/' . $composerJsonFixture);

        try {
            self::assertSame($expectedViolations, Analyse::fixture('App', StructArmedConfig::project(...$arguments)));
        } finally {
            chdir($workingDirectory);
        }
    }

    #[Test]
    public function projectBuildsUponPackage(): void
    {
        $packageRules = StructArmedConfig::package()->getRules();

        self::assertEquals($packageRules, array_intersect_key(StructArmedConfig::project()->getRules(), $packageRules));
    }

    private static function method(string $body): string
    {
        return 'final class A { public function a($a) {' . $body . '} }';
    }

    private static function methods(int $count, string $body): string
    {
        return implode(' ', array_map(static fn (int $number): string => 'public function m' . $number . '()' . $body, range(1, $count)));
    }

    private static function parameters(int $count): string
    {
        return implode(', ', array_map(static fn (int $number): string => '$p' . $number, range(1, $count)));
    }
}
