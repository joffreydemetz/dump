# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.1`: 1.1.0 runs on PHP 8.2 to 8.6 without a
deprecation and keeps receiving fixes on the `1.1` branch.

### Requirements

- `"php": ">=8.5"`; the test suite moves to PHPUnit 13.

### Strict types

`src/Dump.php` declares `strict_types=1`. Your own calls are not affected: strict mode follows the
file that makes the call.

### Changed

- **Return types**: `write()` and `delete()` declare `: static`. A subclass that overrides one of
  them must declare it too.
- **Errors throw**: `write()` throws when the line cannot be written (it was ignored), and `read()`
  throws when the file exists but cannot be read (it returned `''`). `read()` still returns `null`
  for a missing file.
