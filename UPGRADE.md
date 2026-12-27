# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5** and runs on 8.6. On PHP 8.2 to 8.4, stay on the 1.1 line (`^1.1`): it still
gets fixes. The file it writes is the same.

### Changed

- **Errors throw** a `\RuntimeException`, and PHP's warning is no longer raised:
  - `write()` when the line cannot be written (a missing folder, no permission);
  - `read()` when the file exists but cannot be read (it returned `''`). A missing file still gives
    `null`;
  - `delete()` when the file is still there afterwards. A missing file is still not an error.

  If the log must never stop your code, catch it around these calls.
- **Return types**: `write()` and `delete()` declare `: static`. A subclass that overrides one of them
  must declare it too.

### Also in 2.0.0

- `declare(strict_types=1)`. It applies to the package's own code: how your code calls it does not
  change.
- PHPUnit 13 for the package's own tests.
