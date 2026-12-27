# Dump
An append-only text file: one trimmed line per `write()`, read back whole. Used to log runs
(jizy-framework's media cleaner).

## Installation

```bash
composer require jdz/dump
```

## Requirements
- PHP 8.5 or higher (tested on 8.5 and 8.6); on PHP 8.2 to 8.4, use the 1.1 line (`^1.1`)

## Usage

### Basic Example

```php
use JDZ\Utils\Dump;

$dump = new Dump('/path/to/logfile.txt');

// Write content (appends to file)
$dump->write('First line');
$dump->write('Second line');

// Read file contents
$content = $dump->read(); // "First line\nSecond line\n"

// Check if file exists
$dump->exists(); // true

// Delete file
$dump->delete();
$dump->exists(); // false
```

### What `write()` does

- Each call appends one line: the string is trimmed first (spaces, tabs, line breaks,
  NUL, vertical tab and form feed — so leading indentation is lost), then `"\n"` is added.
- The append holds an exclusive lock (`LOCK_EX`): two runs writing at once do not mix
  inside a line.
- The file is created by the first write.

A path holding a NUL byte is refused by the constructor (`ValueError`), on every PHP version.

### Fluent Interface

`write()` and `delete()` return `$this` for chaining:

```php
$dump = new Dump('/tmp/debug.log');
$dump->write('Starting process')
     ->write('Step 1 complete')
     ->write('Step 2 complete');
```

### Reading a Non-Existent File

```php
$dump = new Dump('/path/to/missing.txt');
$dump->read(); // null
```

### Errors

`write()`, `read()` and `delete()` throw a `\RuntimeException` with PHP's reason when they fail (a
missing folder, a directory, no permission). A missing file is not an error: `read()` returns `null`,
`delete()` does nothing.

## Testing

```bash
composer test
# or
vendor/bin/phpunit
```

Tests fail on any PHP deprecation.

## Changelog

See [CHANGELOG.md](CHANGELOG.md); [UPGRADE.md](UPGRADE.md) shows how to move from 1.x to 2.0.0.

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.
