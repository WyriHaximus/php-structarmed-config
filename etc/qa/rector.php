<?php

declare(strict_types=1);

use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use WyriHaximus\RectorPHP\RectorConfig;

return RectorConfig::configure(dirname(__DIR__, 2))
    // Fixtures hold the very code the rules exist to catch
    ->withSkip([dirname(__DIR__, 2) . '/tests/Fixtures'])
    // Violations name the classes in the fixtures, which cannot be loaded
    ->withSkip([StringClassNameToClassConstantRector::class => [dirname(__DIR__, 2) . '/tests']]);
