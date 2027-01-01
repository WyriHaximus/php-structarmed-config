<?php

declare(strict_types=1);

namespace WyriHaximus\StructArmed;

/**
 * The architectures a project can choose from.
 *
 * | | `Hexagonal` | `HexagonalWithDDD` | `DDD` |
 * | --- | --- | --- | --- |
 * | The application reaches the outside world through ports | Yes | Yes | No |
 * | The domain stands on its own | No | Yes | Yes |
 *
 * @api
 */
enum ProjectArchitecture
{
    /**
     * [Hexagonal architecture](https://alistair.cockburn.us/hexagonal-architecture): the application reaches the outside
     * world through ports, interfaces of its own, which adapters in the infrastructure implement. With Mammatus, the
     * crons, the workers and their messages are part of the application, as Mammatus is the adapter that calls it.
     *
     * ```
     * src/
     *   Application/       may use packages for annotations, logging and sending messages
     *   Infrastructure/    may use everything
     *   …                  may use nothing
     * ```
     */
    case Hexagonal;

    /**
     * Hexagonal architecture around a domain that stands on its own, as in
     * [Explicit Architecture](https://herbertograca.com/2017/11/16/explicit-architecture-01-ddd-hexagonal-onion-clean-cqrs-how-i-put-it-all-together/).
     *
     * ```
     * src/
     *   Domain/            may use nothing
     *   Application/       may use the domain, and packages for annotations, logging and sending messages
     *   Infrastructure/    may use everything
     *   …                  may use nothing
     * ```
     */
    case HexagonalWithDDD;

    /**
     * Domain-driven design: the domain stands on its own, whatever the rest of the project looks like.
     *
     * ```
     * src/
     *   Domain/            may use nothing
     *   …                  may use everything
     * ```
     */
    case DDD;
}
