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

`StructArmedConfig` provides the defaults for everything in `src`. Save this as `etc/qa/structarmed.php`:

```php
<?php

declare(strict_types=1);

use WyriHaximus\StructArmed\StructArmedConfig;

return StructArmedConfig::configure();
```

And check the package with:

```bash
vendor/bin/structarmed analyse --config=./etc/qa/structarmed.php
```

It returns StructArmed's `Architecture`, so put what is specific to the package on top:

```php
return StructArmedConfig::configure()
    ->skip(['kiss.method.max_length' => ['src/Generated/']]);
```

## Defaults

| Rule key                                     | Checks                                                         |
|----------------------------------------------|----------------------------------------------------------------|
| `kiss.method.max_cyclomatic_complexity`      | A method has a complexity of at most 15                        |
| `kiss.method.max_length`                     | A method body is at most 100 lines long                        |
| `kiss.method.max_nesting_depth`              | Control structures nest at most 4 levels deep                  |
| `kiss.method.max_parameter_count`            | A method, constructors included, has at most 7 parameters      |
| `solid.class.max_exposed_method_count`       | A class has at most 20 public and protected methods            |
| `solid.interface.max_method_count`           | An interface has at most 7 methods                             |
| `solid.method.must_preserve_parameter_names` | An overriding or implementing method keeps the parameter names |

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
