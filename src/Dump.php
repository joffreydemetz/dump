<?php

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
     * strips by default and 8.2-8.5 did not — the same line on every version.
     */
    private const WHITESPACE = " \n\r\t\v\0\f";

    private string $filePath;

    /**
     * @param string $filePath  The file to append to (created by the first write())
     * @throws \ValueError  when the path holds a NUL byte (no file can have it)
     */
    public function __construct(string $filePath)
    {
        if (str_contains($filePath, "\0")) {
            throw new \ValueError('JDZ\Utils\Dump::__construct(): Argument #1 ($filePath) must not contain any null bytes');
        }

        $this->filePath = $filePath;
    }

    /**
     * Whether the file exists.
     */
    public function exists(): bool
    {
        return \file_exists($this->filePath);
    }

    /**
     * Appends $str as one line: trimmed (leading indentation included), then "\n". The
     * write holds an exclusive lock, so lines of two runs writing at once do not mix.
     *
     * @return $this
     */
    public function write(string $str)
    {
        $str = trim($str, self::WHITESPACE) . "\n";
        \file_put_contents($this->filePath, $str, \FILE_APPEND | \LOCK_EX);
        return $this;
    }

    /**
     * The whole file; null when it does not exist, '' (with PHP's warning) when it cannot
     * be read.
     */
    public function read(): ?string
    {
        if (false === $this->exists()) {
            return null;
        }

        $content = \file_get_contents($this->filePath);

        return false === $content ? '' : $content;
    }

    /**
     * Deletes the file, if it exists.
     *
     * @return $this
     */
    public function delete()
    {
        if (true === $this->exists()) {
            unlink($this->filePath);
        }
        return $this;
    }
}
