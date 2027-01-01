<?php

declare(strict_types=1);

namespace WyriHaximus\StructArmed;

use Boundwize\StructArmed\Architecture;
use Boundwize\StructArmed\Preset\Preset;
use Boundwize\StructArmed\Preset\Presets\SolidPreset;

/** @api */
final class StructArmedConfig
{
    private const array SOURCE_PATHS = ['src/'];

    public static function configure(): Architecture
    {
        return Architecture::define()
            ->withPreset(Preset::SOLID(maxInterfaceMethodCount: 7, sourcePaths: self::SOURCE_PATHS))
            ->withPreset(Preset::KISS(
                maxCyclomaticComplexity: 15,
                maxMethodLength: 100,
                maxParameterCount: 7,
                maxNestingDepth: 4,
                sourcePaths: self::SOURCE_PATHS,
            ))
            ->skipRules([
                SolidPreset::CLASS_MAX_DEPENDENCY_COUNT, // KISS counts constructor parameters as well
                SolidPreset::CLASS_MUST_BE_FINAL, // PHPStan enforces this already
            ]);
    }
}
