<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Utils;

/**
 * An append-only text file: one trimmed line per write(), read back whole.
 */
class Dump
{
    /**
     * Trimmed around each line: trim()'s default list plus the form feed, which PHP 8.6
     * strips by default and 8.5 does not — the same line on every version.
     */
    private const string WHITESPACE = " \n\r\t\v\0\f";

    /**
     * @param string $filePath  The file to append to (created by the first write())
     * @throws \ValueError  when the path holds a NUL byte (no file can have it)
     */
    public function __construct(private readonly string $filePath)
    {
        if (str_contains($filePath, "\0")) {
            throw new \ValueError('JDZ\Utils\Dump::__construct(): Argument #1 ($filePath) must not contain any null bytes');
        }
    }

    /**
     * Whether the file exists.
     *
     * @phpstan-impure
     */
    public function exists(): bool
    {
        // another process may have created or deleted it: not PHP's remembered answer
        \clearstatcache(true, $this->filePath);

        return \file_exists($this->filePath);
    }

    /**
     * Appends $str as one line: trimmed (leading indentation included), then "\n". The
     * write holds an exclusive lock, so lines of two runs writing at once do not mix.
     *
     * @throws \RuntimeException  when the line cannot be written
     */
    public function write(string $str): static
    {
        $line = trim($str, self::WHITESPACE) . "\n";

        if (false === @\file_put_contents($this->filePath, $line, \FILE_APPEND | \LOCK_EX)) {
            throw $this->error('write to');
        }

        return $this;
    }

    /**
     * The whole file; null when it does not exist.
     *
     * @throws \RuntimeException  when the file exists but cannot be read
     */
    public function read(): ?string
    {
        if (!$this->exists()) {
            return null;
        }

        $content = @\file_get_contents($this->filePath);

        if (false === $content) {
            throw $this->error('read');
        }

        return $content;
    }

    /**
     * Deletes the file, if it exists.
     *
     * @throws \RuntimeException  when the file is still there afterwards
     */
    public function delete(): static
    {
        // a file that another run deleted meanwhile is gone too: nothing to report
        if ($this->exists() && !@\unlink($this->filePath) && $this->exists()) {
            throw $this->error('delete');
        }

        return $this;
    }

    /** The failure of the call just made, with PHP's own reason. */
    private function error(string $action): \RuntimeException
    {
        $reason = \error_get_last()['message'] ?? 'unknown reason';

        return new \RuntimeException('Cannot ' . $action . ' ' . $this->filePath . ': ' . $reason);
    }
}
