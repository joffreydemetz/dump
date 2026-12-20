<?php

namespace JDZ\Utils\Tests;

use PHPUnit\Framework\TestCase;
use JDZ\Utils\Dump;

/**
 * A stream wrapper over a plain file that records the flock() operations asked of it.
 */
class LockRecordingStream
{
    /** @var list<int> */
    public static array $locks = [];

    /** @var resource|null */
    public $context;

    /** @var resource */
    private $handle;

    public static function path(string $url): string
    {
        return substr($url, strlen('dumplock://'));
    }

    public function stream_open(string $path, string $mode): bool
    {
        $handle = fopen(self::path($path), $mode);
        if (false === $handle) {
            return false;
        }
        $this->handle = $handle;
        return true;
    }

    public function stream_lock(int $operation): bool
    {
        // 0: PHP asking whether the stream supports locking at all
        if (0 === $operation) {
            return true;
        }

        self::$locks[] = $operation;
        return flock($this->handle, $operation);
    }

    public function stream_write(string $data): int
    {
        return (int) fwrite($this->handle, $data);
    }

    public function stream_read(int $count): string|false
    {
        return fread($this->handle, $count);
    }

    public function stream_eof(): bool
    {
        return feof($this->handle);
    }

    public function stream_close(): void
    {
        fclose($this->handle);
    }

    public function stream_stat(): array|false
    {
        return fstat($this->handle);
    }

    public function stream_set_option(int $option, int $arg1, ?int $arg2): bool
    {
        return false;
    }

    public function url_stat(string $path, int $flags): array|false
    {
        return @stat(self::path($path));
    }
}

class DumpTest extends TestCase
{
    private string $tempFile;

    protected function setUp(): void
    {
        $this->tempFile = sys_get_temp_dir() . '/jdz_dump_test_' . uniqid() . '.txt';
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tempFile)) {
            unlink($this->tempFile);
        }
    }

    public function testExistsReturnsFalseForMissingFile(): void
    {
        $dump = new Dump($this->tempFile);

        $this->assertFalse($dump->exists());
    }

    public function testWriteTrimsAndAddsNewline(): void
    {
        $dump = new Dump($this->tempFile);
        $dump->write('  hello  ');

        $content = file_get_contents($this->tempFile);

        $this->assertEquals("hello\n", $content);
    }

    public function testReadReturnsFileContent(): void
    {
        $dump = new Dump($this->tempFile);
        $dump->write('content');

        $result = $dump->read();

        $this->assertEquals("content\n", $result);
    }

    public function testReadReturnsNullForMissingFile(): void
    {
        $dump = new Dump($this->tempFile);

        $result = $dump->read();

        $this->assertNull($result);
    }

    public function testDeleteRemovesFile(): void
    {
        $dump = new Dump($this->tempFile);
        $dump->write('to be deleted');
        $this->assertTrue($dump->exists());

        $dump->delete();

        $this->assertFalse($dump->exists());
        $this->assertFileDoesNotExist($this->tempFile);
    }

    public function testDeleteReturnsSelfForChaining(): void
    {
        $dump = new Dump($this->tempFile);
        $dump->write('test');

        $result = $dump->delete();

        $this->assertSame($dump, $result);
    }

    public function testDeleteOnMissingFileDoesNotError(): void
    {
        $dump = new Dump($this->tempFile);

        $dump->delete();

        $this->assertFalse($dump->exists());
    }

    public function testWriteDeleteWrite(): void
    {
        $dump = new Dump($this->tempFile);
        $dump->write('old content');
        $dump->delete();
        $dump->write('new content');

        $content = $dump->read();

        $this->assertEquals("new content\n", $content);
        $this->assertStringNotContainsString('old content', $content);
    }

    /**
     * PHP 8.6's trim() strips a form feed, 8.2-8.5 did not: stripped on every version.
     */
    public function testWriteTrimsAFormFeedOnEveryPhpVersion(): void
    {
        $dump = new Dump($this->tempFile);
        $dump->write("\f\t page \f");

        $this->assertSame("page\n", file_get_contents($this->tempFile));
    }

    /**
     * Each line is appended under an exclusive lock: two runs writing at once do not
     * interleave inside a line.
     */
    public function testWriteAppendsUnderAnExclusiveLock(): void
    {
        LockRecordingStream::$locks = [];
        stream_wrapper_register('dumplock', LockRecordingStream::class);

        try {
            (new Dump('dumplock://' . $this->tempFile))->write('one')->write('two');
        } finally {
            stream_wrapper_unregister('dumplock');
        }

        $this->assertSame("one\ntwo\n", file_get_contents($this->tempFile));
        $this->assertContains(LOCK_EX, LockRecordingStream::$locks);
    }

    /**
     * A path holding a NUL byte is refused when the Dump is built, on every PHP version
     * (8.2-8.5 refused it only in write(), 8.6 also in exists(), read() and delete()).
     */
    public function testAPathWithANulByteIsRefused(): void
    {
        $this->expectException(\ValueError::class);

        new Dump($this->tempFile . "\0.txt");
    }

    /**
     * A path that exists but cannot be read as a file (a directory) reads as '', with
     * PHP's warning, as before; a missing file stays null.
     */
    public function testReadOnAnUnreadablePathIsAnEmptyString(): void
    {
        $warnings = [];
        set_error_handler(static function (int $errno, string $message) use (&$warnings): bool {
            $warnings[] = $message;
            return true;
        });

        try {
            $result = (new Dump(sys_get_temp_dir()))->read();
        } finally {
            restore_error_handler();
        }

        $this->assertSame('', $result);
        $this->assertNotEmpty($warnings);
    }

    public function testFluentChaining(): void
    {
        $dump = new Dump($this->tempFile);

        $dump->write('line1')
             ->write('line2')
             ->write('line3');

        $content = $dump->read();

        $this->assertEquals("line1\nline2\nline3\n", $content);
    }
}
