<?php

declare(strict_types=1);

namespace WyriHaximus\Tests\StructArmed;

use Boundwize\StructArmed\Analyser\Analyser;
use Boundwize\StructArmed\Rule\RuleViolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WyriHaximus\StructArmed\StructArmedConfig;

use function array_map;
use function file_put_contents;
use function implode;
use function iterator_to_array;
use function mkdir;
use function range;
use function rmdir;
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
    public function configure(string $source, array $expectedRuleKeys): void
    {
        $packageRoot = sys_get_temp_dir() . '/structarmed-config-' . uniqid('', true);
        mkdir($packageRoot . '/src', 0777, true);
        file_put_contents($packageRoot . '/src/source.php', '<?php namespace App; ' . $source);

        try {
            self::assertSame(
                $expectedRuleKeys,
                array_map(
                    static fn (RuleViolation $violation): string => $violation->ruleKey,
                    iterator_to_array(new Analyser($packageRoot)->analyse(StructArmedConfig::configure()), false),
                ),
            );
        } finally {
            unlink($packageRoot . '/src/source.php');
            rmdir($packageRoot . '/src');
            rmdir($packageRoot);
        }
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
