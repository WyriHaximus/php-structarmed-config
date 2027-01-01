<?php

declare(strict_types=1);

namespace WyriHaximus\Tests\StructArmed\Rules;

use Boundwize\StructArmed\Architecture;
use Mammatus\Cron\Attributes\Cron;
use Mammatus\Cron\Contracts\Action;
use Mammatus\Queue\Contracts\Worker;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WyriHaximus\StructArmed\Rules\MustPairAttributeWithInterfaceRule;
use WyriHaximus\Tests\StructArmed\Analyse;
use WyriHaximus\Tests\StructArmed\SplitOut;

final class MustPairAttributeWithInterfaceRuleTest extends TestCase
{
    #[Test]
    public function classesMustHaveBothOrNeither(): void
    {
        self::assertSame(
            [
                'crons: Class [App\\MissingAttribute] must carry #[Mammatus\\Cron\\Attributes\\Cron] and implement [Mammatus\\Cron\\Contracts\\Action], or neither',
                'crons: Class [App\\MissingInterface] must carry #[Mammatus\\Cron\\Attributes\\Cron] and implement [Mammatus\\Cron\\Contracts\\Action], or neither',
                'pods: Class [App\\LoneSplitOut] must carry #[WyriHaximus\\Tests\\StructArmed\\SplitOut] and implement [Mammatus\\Cron\\Contracts\\Action] or [Mammatus\\Queue\\Contracts\\Worker], or neither',
                'pods: Class [App\\MissingAttribute] must carry #[WyriHaximus\\Tests\\StructArmed\\SplitOut] and implement [Mammatus\\Cron\\Contracts\\Action] or [Mammatus\\Queue\\Contracts\\Worker], or neither',
            ],
            Analyse::fixture('MustPairAttributeWithInterface', Architecture::define()
                ->layer('Source', 'src/')
                ->rule('crons', new MustPairAttributeWithInterfaceRule('Source', Cron::class, Action::class))
                ->rule('pods', new MustPairAttributeWithInterfaceRule('Source', SplitOut::class, Action::class, Worker::class))),
        );
    }
}
