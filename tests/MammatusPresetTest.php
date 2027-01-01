<?php

declare(strict_types=1);

namespace WyriHaximus\Tests\StructArmed;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WyriHaximus\StructArmed\MammatusPreset;

use function chdir;
use function file_put_contents;
use function getcwd;
use function mkdir;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

final class MammatusPresetTest extends TestCase
{
    /** @return iterable<string, array{string, bool}> */
    public static function provideComposerJsons(): iterable
    {
        foreach (['app', 'cron-attributes', 'cron-contracts', 'queue-attributes', 'queue-contracts'] as $package) {
            yield $package => ['{"require": {"php": "^8.4", "mammatus/' . $package . '": "*"}}', true];
            yield $package . ' for development' => ['{"require": {"php": "^8.4"}, "require-dev": {"mammatus/' . $package . '": "*"}}', true];
        }

        yield 'another Mammatus package' => ['{"require": {"mammatus/life-cycle-events": "*"}}', false];
        yield 'suggested only' => ['{"suggest": {"mammatus/app": "*"}}', false];
        yield 'no requirements' => ['{}', false];
        yield 'requirements that are not an object' => ['{"require": "mammatus/app"}', false];
        yield 'invalid JSON' => ['{', false];
    }

    #[Test]
    #[DataProvider('provideComposerJsons')]
    public function isRequired(string $composerJson, bool $expected): void
    {
        $workingDirectory = (string) getcwd();
        $projectRoot      = sys_get_temp_dir() . '/structarmed-config-' . uniqid('', true);
        mkdir($projectRoot);
        file_put_contents($projectRoot . '/composer.json', $composerJson);
        chdir($projectRoot);

        try {
            self::assertSame($expected, MammatusPreset::isRequired());
        } finally {
            chdir($workingDirectory);
            unlink($projectRoot . '/composer.json');
            rmdir($projectRoot);
        }
    }

    #[Test]
    public function isNotRequiredWithoutComposerJson(): void
    {
        $workingDirectory = (string) getcwd();
        chdir(__DIR__);

        try {
            self::assertFalse(MammatusPreset::isRequired());
        } finally {
            chdir($workingDirectory);
        }
    }
}
