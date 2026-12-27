# Changelog

All notable changes to `jdz/dump`. Versions follow [semantic versioning](https://semver.org/).

## 2.0.0 — 2026-12-27

PHP >= 8.5, tested on 8.5 and 8.6. The 1.1 line stays open for fixes on PHP 8.2 to 8.4. How to move:
[UPGRADE.md](UPGRADE.md).

- **Changed**: a failure throws a `\RuntimeException` with PHP's reason. `write()` and `delete()` went on
  after a warning, `read()` returned `''`.
- **Changed**: `write()` and `delete()` declare `: static`.
- **Fixed**: a file created or deleted by another process is seen at once; PHP's remembered answer was
  used.
- `declare(strict_types=1)`; PHPUnit 13.

## 1.1.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 2.0.0 changes.

- `write()` appends under an exclusive lock (`FILE_APPEND | LOCK_EX`): two runs writing at once do not mix inside a line.
- **Fixed**: `write()` strips a form feed around the line on every PHP version (PHP 8.6's `trim()` strips it, 8.2–8.5 did not).
- **Fixed**: a path holding a NUL byte is refused by the constructor with a `ValueError` on every PHP version. On 8.2–8.5 only `write()` threw it (`exists()` / `read()` / `delete()` answered as for a missing file); on 8.6 every method threw it.
- `read()` returns `''` explicitly when the file exists but cannot be read (it relied on PHP turning `false` into `''`); PHP's warning is unchanged.
- Docblocks on every method, license header; README: what `write()` does, the read error.
- Development: tests fail on any PHP deprecation; run on PHP 8.2 to 8.6.

## 1.0.1 — 2026-04-09

- Unit tests and README.

## 1.0.0 — 2025-03-31

- First release.
