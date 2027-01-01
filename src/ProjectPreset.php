<?php

declare(strict_types=1);

namespace WyriHaximus\StructArmed;

use Boundwize\StructArmed\Architecture;
use Boundwize\StructArmed\Preset\PresetInterface;
use Boundwize\StructArmed\Rule\Rules\Class_\MayNotExtendClassRule;
use Boundwize\StructArmed\Rule\Rules\Composer\Psr4NamespaceRule;
use Boundwize\StructArmed\Rule\Rules\Usage\MayNotCallFunctionRule;
use Boundwize\StructArmed\Rule\Rules\Usage\MayNotUseLanguageConstructRule;
use Boundwize\StructArmed\Rule\Rules\Usage\MayNotUseSuperglobalsRule;
use PHPUnit\Framework\TestCase;
use WyriHaximus\StructArmed\Rules\MayNotBeProxyRule;

/** What every project shares, whatever its architecture. */
final readonly class ProjectPreset implements PresetInterface
{
    public function apply(Architecture $architecture): void
    {
        $architecture
            ->layer(Layers::SOURCE, 'src/')
            ->layer(Layers::TESTS, 'tests/')
            ->rule('source.must_match_psr4', new Psr4NamespaceRule(Layers::SOURCE))
            ->rule('tests.must_match_psr4', new Psr4NamespaceRule(Layers::TESTS))
            ->rule('source.may_not_contain_proxies', new MayNotBeProxyRule(Layers::SOURCE))
            ->rule('source.may_not_call_getenv', new MayNotCallFunctionRule(Layers::SOURCE, ForbiddenFunctions::GETENV))
            ->rule('source.may_not_use_superglobals', new MayNotUseSuperglobalsRule(Layers::SOURCE))
            ->rule('source.may_not_exit', new MayNotUseLanguageConstructRule(Layers::SOURCE, ForbiddenFunctions::EXIT))
            ->rule('source.may_not_call_assert', new MayNotCallFunctionRule(Layers::SOURCE, ForbiddenFunctions::ASSERT))
            ->rule('tests.may_not_call_assert', new MayNotCallFunctionRule(Layers::TESTS, ForbiddenFunctions::ASSERT))
            ->rule('tests.may_not_extend_phpunit', new MayNotExtendClassRule(Layers::TESTS, TestCase::class));
    }
}
