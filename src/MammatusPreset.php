<?php

declare(strict_types=1);

namespace WyriHaximus\StructArmed;

use Boundwize\StructArmed\Architecture;
use Boundwize\StructArmed\Composer\ComposerJsonProvider;
use Boundwize\StructArmed\Preset\PresetInterface;
use Mammatus\Cron\Attributes\Cron;
use Mammatus\Cron\Contracts\Action;
use Mammatus\Queue\Attributes\Consumer;
use Mammatus\Queue\Contracts\Worker;
use WyriHaximus\StructArmed\Rules\MayNotDependOnEntryPointRule;
use WyriHaximus\StructArmed\Rules\MustBeNamedRule;
use WyriHaximus\StructArmed\Rules\MustPairAttributeWithInterfaceRule;

use function array_any;
use function array_key_exists;
use function getcwd;
use function is_array;

/** What every project running on Mammatus shares, whatever its architecture. */
final readonly class MammatusPreset implements PresetInterface
{
    private const array PACKAGES = [
        'mammatus/app',
        'mammatus/cron-attributes',
        'mammatus/cron-contracts',
        'mammatus/queue-attributes',
        'mammatus/queue-contracts',
    ];

    /** Whether the `composer.json` of the project StructArmed runs in requires Mammatus */
    public static function isRequired(): bool
    {
        $composer = new ComposerJsonProvider()->config((string) getcwd());

        return array_any(
            [$composer['require'] ?? null, $composer['require-dev'] ?? null],
            static fn (mixed $requires): bool => is_array($requires) && array_any(self::PACKAGES, static fn (string $package): bool => array_key_exists($package, $requires)),
        );
    }

    public function apply(Architecture $architecture): void
    {
        $architecture
            ->rule('source.must_pair_cron_with_action', new MustPairAttributeWithInterfaceRule(Layers::SOURCE, Cron::class, Action::class))
            ->rule('source.must_pair_consumer_with_worker', new MustPairAttributeWithInterfaceRule(Layers::SOURCE, Consumer::class, Worker::class))
            ->rule('source.may_not_depend_on_entry_point', new MayNotDependOnEntryPointRule(Layers::SOURCE))
            ->rule('source.must_name_crons_after_what_they_do', new MustBeNamedRule(Layers::SOURCE, Action::class, '/(?<!Cron)$/', 'SyncBuilds'))
            ->rule('source.must_name_workers_after_who_does_the_work', new MustBeNamedRule(Layers::SOURCE, Worker::class, '/(?<!Work|Consum|Handl)[eo]r$/', 'DirectoryResolver'));
    }
}
