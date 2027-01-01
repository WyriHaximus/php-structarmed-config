<?php

declare(strict_types=1);

namespace WyriHaximus\StructArmed;

use Boundwize\StructArmed\Architecture;
use Boundwize\StructArmed\Preset\Preset;
use Boundwize\StructArmed\Preset\Presets\SolidPreset;
use Boundwize\StructArmed\Rule\Rules\Class_\MayNotImplementInterfaceRule;
use Mammatus\Cron\Contracts\Action;
use Mammatus\Queue\Contracts\Work;
use Mammatus\Queue\Contracts\Worker;
use WyriHaximus\StructArmed\Rules\MayOnlyUseRule;

use function array_map;

/** @api */
final class StructArmedConfig
{
    private const array SOURCE_PATHS = ['src/'];

    /** What an application needs to be called by Mammatus */
    private const array MAMMATUS_NAMESPACES = [
        'Mammatus\Cron\Attributes',
        'Mammatus\Cron\Contracts',
        'Mammatus\Kubernetes',
        'Mammatus\Queue\Attributes',
        'Mammatus\Queue\Contracts',
    ];

    /** For packages: keeps classes, interfaces, and methods small and simple */
    public static function package(): Architecture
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

    /**
     * For projects: everything packages get, what projects share, and the architecture they pick. Those that require
     * Mammatus are kept to what it expects of crons, workers, and messages as well.
     */
    public static function project(ProjectArchitecture $projectArchitecture = ProjectArchitecture::HexagonalWithDDD): Architecture
    {
        $architecture = self::package()->withPreset(new ProjectPreset());
        $usesMammatus = MammatusPreset::isRequired();
        $core         = [];

        if ($usesMammatus) {
            $architecture->withPreset(new MammatusPreset());
        }

        if ($projectArchitecture !== ProjectArchitecture::Hexagonal) {
            $core = [Layers::DOMAIN];
            $architecture
                ->layer(Layers::DOMAIN, 'src/' . Layers::DOMAIN)
                ->rule('domain.may_only_use_itself', new MayOnlyUseRule(Layers::DOMAIN));
        }

        if ($projectArchitecture === ProjectArchitecture::DDD) {
            return $architecture;
        }

        $architecture
            ->layer(Layers::APPLICATION, 'src/' . Layers::APPLICATION)
            ->layer(Layers::INFRASTRUCTURE, 'src/' . Layers::INFRASTRUCTURE)
            ->layer(Layers::ELSEWHERE, 'src/', array_map(static fn (string $layer): string => 'src/' . $layer, [...$core, Layers::APPLICATION, Layers::INFRASTRUCTURE]))
            ->rule('source.must_be_in_a_layer', new MayOnlyUseRule(Layers::ELSEWHERE))
            ->rule('application.may_only_reach_out_through_ports', new MayOnlyUseRule(
                Layers::APPLICATION,
                'DI\Attribute',
                'EventSauce\ObjectHydrator',
                'OpenTelemetry\API\Instrumentation',
                'Psr\Log',
                'WyriHaximus\PSR3',
                ...($usesMammatus ? self::MAMMATUS_NAMESPACES : []),
                ...$core,
            ));

        if ($usesMammatus) {
            $architecture
                ->rule('infrastructure.may_not_contain_crons', new MayNotImplementInterfaceRule(Layers::INFRASTRUCTURE, Action::class))
                ->rule('infrastructure.may_not_contain_workers', new MayNotImplementInterfaceRule(Layers::INFRASTRUCTURE, Worker::class))
                ->rule('infrastructure.may_not_contain_messages', new MayNotImplementInterfaceRule(Layers::INFRASTRUCTURE, Work::class));
        }

        return $architecture;
    }
}
