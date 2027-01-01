# StructArmed Config

🏛️ [StructArmed](https://github.com/boundwize/structarmed) configuration tooling.

![Continuous Integration](https://github.com/WyriHaximus/php-structarmed-config/workflows/Continuous%20Integration/badge.svg)
[![Latest Stable Version](https://poser.pugx.org/wyrihaximus/structarmed-config/v/stable.png)](https://packagist.org/packages/wyrihaximus/structarmed-config)
[![Total Downloads](https://poser.pugx.org/wyrihaximus/structarmed-config/downloads.png)](https://packagist.org/packages/wyrihaximus/structarmed-config)
[![License](https://poser.pugx.org/wyrihaximus/structarmed-config/license.png)](https://packagist.org/packages/wyrihaximus/structarmed-config)

## Installation

To install via [Composer](https://getcomposer.org/), use the command below, it will automatically detect the latest version and bind it with `^`.

```bash
composer require wyrihaximus/structarmed-config --dev
```

It comes with [`wyrihaximus/test-utilities`](https://github.com/WyriHaximus/php-test-utilities), so require this package directly in packages that can't require that one.

## Usage

`StructArmedConfig` has an entry point for packages, and one for projects. Save the one that fits as
`etc/qa/structarmed.php`:

```php
<?php

declare(strict_types=1);

use WyriHaximus\StructArmed\StructArmedConfig;

return StructArmedConfig::package(); // Or StructArmedConfig::project()
```

And check the code with:

```bash
vendor/bin/structarmed analyse --config=./etc/qa/structarmed.php
```

Both return StructArmed's `Architecture`, so put what is specific to the package or project on top:

```php
return StructArmedConfig::package()
    ->skip(['kiss.method.max_length' => ['src/Generated/']]);
```

## Packages

`StructArmedConfig::package()` provides the defaults for everything in `src`:

| Rule key                                     | Checks                                                         |
|----------------------------------------------|----------------------------------------------------------------|
| `kiss.method.max_cyclomatic_complexity`      | A method has a complexity of at most 15                        |
| `kiss.method.max_length`                     | A method body is at most 100 lines long                        |
| `kiss.method.max_nesting_depth`              | Control structures nest at most 4 levels deep                  |
| `kiss.method.max_parameter_count`            | A method, constructors included, has at most 7 parameters      |
| `solid.class.max_exposed_method_count`       | A class has at most 20 public and protected methods            |
| `solid.interface.max_method_count`           | An interface has at most 7 methods                             |
| `solid.method.must_preserve_parameter_names` | An overriding or implementing method keeps the parameter names |

## Projects

`StructArmedConfig::project()` builds upon `package()`: a project gets everything above, [what every project
gets](#what-every-project-gets), and the [architecture](#architectures) it picks. Those on [Mammatus](#mammatus) get the
rules for that as well:

```php
use Mammatus\Cron\Contracts\Action;
use Mammatus\Kubernetes\Attributes\SplitOut;
use Mammatus\Queue\Contracts\Worker;
use WyriHaximus\StructArmed\Layers;
use WyriHaximus\StructArmed\Rules\MayOnlyUseRule;
use WyriHaximus\StructArmed\Rules\MustPairAttributeWithInterfaceRule;
use WyriHaximus\StructArmed\StructArmedConfig;

return StructArmedConfig::project()
    // A protocol, on its own inside the infrastructure, with files to read
    ->layer('Protocol', 'src/Infrastructure/Protocol/')
    ->rule('protocol.may_only_use_the_domain', new MayOnlyUseRule('Protocol', Layers::DOMAIN, 'fopen', 'fread', 'fclose'))
    ->rule('source.must_run_in_its_own_pod', new MustPairAttributeWithInterfaceRule(Layers::SOURCE, SplitOut::class, Action::class, Worker::class));
```

### Architectures

A project gets `HexagonalWithDDD`, unless it picks another
[`ProjectArchitecture`](src/ProjectArchitecture.php):

```php
use WyriHaximus\StructArmed\ProjectArchitecture;
use WyriHaximus\StructArmed\StructArmedConfig;

return StructArmedConfig::project(ProjectArchitecture::Hexagonal);
```

|                                                         | `Hexagonal` | `HexagonalWithDDD` | `DDD` |
|---------------------------------------------------------|-------------|--------------------|-------|
| The application reaches the outside world through ports | Yes         | Yes                | No    |
| The domain stands on its own                            | No          | Yes                | Yes   |

#### `Hexagonal`

[Hexagonal architecture](https://alistair.cockburn.us/hexagonal-architecture): the application reaches the outside
world through ports: interfaces of its own, with adapters for them in the infrastructure.

| Layer            | Path                  | May use                                                     |
|------------------|-----------------------|-------------------------------------------------------------|
| `Application`    | `src/Application/`    | Itself, and packages for annotations, logging, and messages |
| `Infrastructure` | `src/Infrastructure/` | Everything                                                  |
| `Elsewhere`      | The rest of `src/`    | Nothing                                                     |

The packages the application may use are [`php-di/php-di`](https://github.com/PHP-DI/PHP-DI)'s attributes,
[`eventsauce/object-hydrator`](https://github.com/EventSaucePHP/ObjectHydrator),
[`open-telemetry/api`](https://github.com/opentelemetry-php/api)'s instrumentation,
[`psr/log`](https://github.com/php-fig/log), and everything in the `WyriHaximus\PSR3` namespace, such as
[`wyrihaximus/psr-3-context-logger`](https://github.com/WyriHaximus/php-psr-3-context-logger). Projects on
[Mammatus](#mammatus) may use more.

#### `HexagonalWithDDD`

Hexagonal architecture around a domain that stands on its own, as in
[Explicit Architecture](https://herbertograca.com/2017/11/16/explicit-architecture-01-ddd-hexagonal-onion-clean-cqrs-how-i-put-it-all-together/).

| Layer            | Path                  | May use                                                                 |
|------------------|-----------------------|-------------------------------------------------------------------------|
| `Domain`         | `src/Domain/`         | Itself                                                                  |
| `Application`    | `src/Application/`    | Itself, the domain, and packages for annotations, logging, and messages |
| `Infrastructure` | `src/Infrastructure/` | Everything                                                              |
| `Elsewhere`      | The rest of `src/`    | Nothing                                                                 |

#### `DDD`

Domain-driven design: the domain stands on its own, whatever the rest of the project looks like.

| Layer    | Path          | May use    |
|----------|---------------|------------|
| `Domain` | `src/Domain/` | Itself     |
| `Source` | `src/`        | Everything |

### What every project gets

| Rule key                          | Checks                                                                                                     |
|-----------------------------------|------------------------------------------------------------------------------------------------------------|
| `source.must_match_psr4`          | Classes in `src/` match the PSR-4 autoloading in `composer.json`                                           |
| `tests.must_match_psr4`           | Classes in `tests/` match the PSR-4 autoloading in `composer.json`                                         |
| `source.may_not_contain_proxies`  | A class does more than pass its calls on to another class of the project                                   |
| `source.may_not_call_getenv`      | Configuration comes in through the container                                                               |
| `source.may_not_use_superglobals` | No `$_SERVER`, `$_ENV`, and the like                                                                       |
| `source.may_not_exit`             | The project decides when it stops, not one of its classes                                                  |
| `source.may_not_call_assert`      | No `assert()` in `src/`                                                                                    |
| `tests.may_not_call_assert`       | No `assert()` in `tests/`                                                                                  |
| `tests.may_not_extend_phpunit`    | Tests extend [`wyrihaximus/test-utilities`](https://github.com/WyriHaximus/php-test-utilities)' `TestCase` |

The architectures add their own:

| Rule key                                       | Architectures                   |
|------------------------------------------------|---------------------------------|
| `domain.may_only_use_itself`                   | `HexagonalWithDDD`, `DDD`       |
| `source.must_be_in_a_layer`                    | `Hexagonal`, `HexagonalWithDDD` |
| `application.may_only_reach_out_through_ports` | `Hexagonal`, `HexagonalWithDDD` |

### Mammatus

[Mammatus](https://github.com/MammatusPHP/app) calls into a project through crons, workers, and the messages those
workers handle. What it expects of those applies to projects with one of these in the `require` or `require-dev` of
their `composer.json`, and to no others:

- [`mammatus/app`](https://github.com/MammatusPHP/app)
- [`mammatus/cron-attributes`](https://github.com/MammatusPHP/cron-attributes)
- [`mammatus/cron-contracts`](https://github.com/MammatusPHP/cron-contracts)
- [`mammatus/queue-attributes`](https://github.com/MammatusPHP/queue-attributes)
- [`mammatus/queue-contracts`](https://github.com/MammatusPHP/queue-contracts)

| Rule key                                           | Checks                                                                  |
|----------------------------------------------------|-------------------------------------------------------------------------|
| `source.must_pair_cron_with_action`                | A class carries `#[Cron]` and implements `Action`, or neither           |
| `source.must_pair_consumer_with_worker`            | A class carries `#[Consumer]` and implements `Worker`, or neither       |
| `source.may_not_depend_on_entry_point`             | Nothing but Mammatus calls crons and workers                            |
| `source.must_name_crons_after_what_they_do`        | `SyncBuilds`, not `SyncBuildsCron`                                      |
| `source.must_name_workers_after_who_does_the_work` | `DirectoryResolver`, not `ResolveDirectory` or `ResolveDirectoryWorker` |

With `Hexagonal` and `HexagonalWithDDD` the crons, the workers, and their messages are part of the application, as
Mammatus is the adapter that calls it. The application may also use the cron and queue packages above, and everything in
the `Mammatus\Kubernetes` namespace, such as
[`mammatus/kubernetes-attributes`](https://github.com/MammatusPHP/kubernetes-attributes). The infrastructure may not
hold any crons, workers, or messages:

| Rule key                                  | Checks                                        |
|-------------------------------------------|-----------------------------------------------|
| `infrastructure.may_not_contain_crons`    | No class in the infrastructure is an `Action` |
| `infrastructure.may_not_contain_workers`  | No class in the infrastructure is a `Worker`  |
| `infrastructure.may_not_contain_messages` | No class in the infrastructure is a `Work`    |

### Skipping rules

Skip a rule by its key, the whole rule or for some paths:

```php
return StructArmedConfig::project()
    ->skipRule('source.may_not_contain_proxies')
    ->skip(['source.may_not_call_getenv' => ['src/Infrastructure/Environment.php']]);
```

### Rules

The rules behind `project()` are there for projects to use as well, with [`Layers`](src/Layers.php) for the names of the
layers. Each class documents itself with examples of what it allows and what not.

| Rule                                                                                     | Checks                                                                                        |
|------------------------------------------------------------------------------------------|-----------------------------------------------------------------------------------------------|
| [`MayOnlyUseRule`](src/Rules/MayOnlyUseRule.php)                                         | A layer uses nothing but itself, the layers and packages it receives, and what comes with PHP |
| [`MustPairAttributeWithInterfaceRule`](src/Rules/MustPairAttributeWithInterfaceRule.php) | A class carries the attribute and implements one of the interfaces, or neither                |
| [`MustBeNamedRule`](src/Rules/MustBeNamedRule.php)                                       | A class implementing an interface has a name matching a pattern                               |
| [`MayNotDependOnEntryPointRule`](src/Rules/MayNotDependOnEntryPointRule.php)             | No class depends on a cron or a worker                                                        |
| [`MayNotBeProxyRule`](src/Rules/MayNotBeProxyRule.php)                                   | A class does more than pass every call on to the same class of the project                    |

`MayOnlyUseRule` looks at packages as well as layers, where StructArmed's `ruleset()` looks at layers alone. What comes
with PHP to reach files, databases, other programs, and other machines, such as `unlink`, `PDO`, or `exec`, counts as
something a layer has to receive:

```php
->rule('infrastructure.may_only_use', new MayOnlyUseRule(Layers::INFRASTRUCTURE, Layers::DOMAIN, Layers::APPLICATION, 'Psr\Log', 'copy', 'unlink'))
```

## License

The MIT License (MIT)

Copyright © 2027 Cees-Jan Kiewiet

<!-- vale write-good = NO -->
<!-- vale proselint.CurlyQuotes = NO -->
Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

<!-- vale neighbor.AllCapsProse = NO -->
THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
<!-- vale neighbor.AllCapsProse = yes -->
<!-- vale write-good = yes -->
<!-- vale proselint.CurlyQuotes = yes -->
