<?php

declare(strict_types=1);

namespace WyriHaximus\StructArmed;

/**
 * The names of the layers in a project, for rules of its own.
 *
 * @api
 */
final class Layers
{
    public const string SOURCE = 'Source';
    public const string TESTS  = 'Tests';

    public const string DOMAIN         = 'Domain';
    public const string APPLICATION    = 'Application';
    public const string INFRASTRUCTURE = 'Infrastructure';

    /** What is in the source, but in none of the layers of the architecture */
    public const string ELSEWHERE = 'Elsewhere';
}
