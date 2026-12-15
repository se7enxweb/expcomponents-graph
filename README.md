# expcomponents-graph

A component for creating pie charts, line graphs and other kinds of diagrams.

This is the Exponential Components fork of [zetacomponents/Graph](https://github.com/zetacomponents/Graph),
maintained by 7x (se7en.x) and the Exponential Foundation for Exponential and anyone else
who uses the Zeta Components Graph component on current PHP versions. All credit for the
component goes to the Zeta Components authors listed in `composer.json` and `CREDITS`;
the upstream copyright notices (`NOTICE`) and the Apache License 2.0 (`LICENSE.txt`)
are kept unchanged.

## What is different from upstream

- The package is `se7enxweb/expcomponents-graph` and replaces `zetacomponents/graph`,
  so a project that requires the upstream package gets this one in its place.
- It requires the Exponential forks of the components it builds on (`se7enxweb/expcomponents-base`),
  which replace their upstream packages in the same way.
- The class names (`ezc*`) and the API are unchanged.
- Changes made in this fork are listed in `ChangeLog`.

## Installation

```bash
composer require se7enxweb/expcomponents-graph
```

## Tests

```bash
composer update
vendor/bin/phpunit
```

The suite runs on every push for PHP 7.4, 8.0, 8.1, 8.2, 8.3, 8.4, 8.5 and 8.6.

## PHP 8.6 compatibility

### Why it runs on PHP 8.6

- The test suite was run on PHP 8.6 and 8.5 with `error_reporting=-1` and
  `display_errors=1`, and every deprecation was counted: none comes from this
  package's code.
- Every file under `src/` and `tests/` passes `php -l` on PHP 7.4 (the oldest
  version tested), 8.0 and 8.6.
- The suite also passes on PHP 7.4, so the changes keep the old versions
  working.
- The GitHub Actions workflow runs the suite on PHP 7.4 to 8.6.

### What changed for 8.6

- `ezcGraphRotation::__construct()` no longer returns the value of
  `parent::__construct()`. PHP 8.6 deprecates returning a value from a
  constructor.
- Renderers no longer use `null` as an array offset when they record element
  references for a data point without a data set or point name (deprecated
  since PHP 8.5). The key is the empty string, as PHP used before.
- The GD driver calls `imagedestroy()` only before PHP 8.0 (it has had no
  effect since and is deprecated in 8.5).
- `ezcGraphVerboseDriver::drawTextBox()` declares its optional rotation as
  `?ezcGraphRotation` (implicitly nullable types are deprecated since 8.4).
- Since 1.7.5 the SVG driver no longer calls `utf8_decode()` (deprecated since
  PHP 8.2) to estimate text widths. It converts UTF-8 to ISO-8859-1 with iconv
  if available, else with `mb_convert_encoding()`, else in plain PHP; characters
  outside ISO-8859-1 become `?` as before. Each of the three ways has its own
  tests, so they run whichever extensions are loaded. The escaping for non UTF-8
  encodings no longer calls `create_function()`, which PHP 8.0 removed.

### PHP 8.5 and 8.6 changes relevant to this package

- Returning a value from a constructor (8.6), `null` as an array offset and
  `imagedestroy()` (8.5), implicitly nullable parameter types (8.4).

### Where problems could still come up

- The `imagedestroy()` call behind the `PHP_VERSION_ID` check runs only on
  PHP 7, so it is tested only there.
- The image comparison tests compare rendered output with stored images within
  a tolerance. Different GD, FreeType, Cairo or font versions can render a few
  pixels differently; such a failure is a platform difference, not a PHP 8.6
  problem. 12 tests skip when a driver extension (Cairo, Ming) is missing.
- Drivers the suite skips on your platform are less proven there.

### Finding a problem yourself

Run your code and the package tests with every notice shown, so that a
deprecation is not hidden:

```bash
composer update
php -d error_reporting=-1 -d display_errors=1 vendor/bin/phpunit
```

Any line starting with `Deprecated:` that names a file under `src/` of this
package is a problem in this package; lines naming `vendor/` come from the test
tools. In an application, set `error_reporting = E_ALL` and log or display
`E_DEPRECATED` while you test on PHP 8.6.

### Reporting an issue

Open an issue at https://github.com/se7enxweb/expcomponents-graph/issues with the
PHP version (`php -v`), the operating system, the extensions involved
(GD, Cairo or the SVG/Flash driver), the full message and a short script or image that reproduces it.

## License

Apache License 2.0, see `LICENSE.txt` and `NOTICE`.
