<?php

declare(strict_types=1);

namespace WyriHaximus\Tests\StructArmed\Rules;

use Boundwize\StructArmed\Architecture;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WyriHaximus\StructArmed\Rules\MayNotBeProxyRule;
use WyriHaximus\Tests\StructArmed\Analyse;

final class MayNotBeProxyRuleTest extends TestCase
{
    #[Test]
    public function classesMustDoMoreThanPassTheirCallsOn(): void
    {
        self::assertSame(
            [
                'proxies: Class [App\\CachedBuilds] must do more than pass its calls on to [App\\LatestBuilds], which can take its place',
                'proxies: Class [App\\SyncBuildsCron] must do more than pass its calls on to [App\\SyncBuilds], which can take its place',
            ],
            Analyse::fixture('MayNotBeProxy', Architecture::define()
                ->layer('Source', 'src/')
                ->layer('Other', 'other/')
                ->rule('proxies', new MayNotBeProxyRule('Source'))),
        );
    }
}
