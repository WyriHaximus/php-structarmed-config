<?php

declare(strict_types=1);

namespace WyriHaximus\StructArmed;

/** The functions a project may not call. */
final class ForbiddenFunctions
{
    public const string ASSERT = 'assert';
    public const string EXIT   = 'exit';
    public const string GETENV = 'getenv';
}
