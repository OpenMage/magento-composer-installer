<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento;

use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;

/**
 * Class GitIgnoreTest
 * @package MagentoHackathon\Composer\Magento
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 */
final class GitIgnoreTest extends TestCase
{
    private $gitIgnoreFile;

    protected function setUp(): void
    {
        vfsStream::setup('root');
        $this->gitIgnoreFile = vfsStream::url('root/.gitignore');
    }

    public function testIfFileNotExistsItIsCreated(): void
    {
        $gitIgnore = new GitIgnore($this->gitIgnoreFile);
        $gitIgnore->addEntry('file1');
        $gitIgnore->write();
        self::assertFileExists($this->gitIgnoreFile);
    }

    public function testIfFileExistsExistingLinesAreLoaded(): void
    {
        $lines = ['/line1', '/line2'];
        file_put_contents($this->gitIgnoreFile, implode("\n", $lines));
        $gitIgnore = new GitIgnore($this->gitIgnoreFile);
        self::assertFileExists($this->gitIgnoreFile);
        self::assertSame(['/line1', '/line2'], $gitIgnore->getEntries());
    }

    public function testAddEntryDoesNotAddDuplicates(): void
    {
        $gitIgnore = new GitIgnore($this->gitIgnoreFile);
        $gitIgnore->addEntry('file1.txt');
        $gitIgnore->addEntry('file1.txt');
        self::assertCount(1, $gitIgnore->getEntries());
    }

    public function testGitIgnoreIsNotWrittenIfNoAdditions(): void
    {
        $lines = ['line1', 'line2'];
        file_put_contents($this->gitIgnoreFile, implode("\n", $lines));
        $writeTime = filemtime($this->gitIgnoreFile);
        $gitIgnore = new GitIgnore($this->gitIgnoreFile);
        $gitIgnore->write();
        clearstatcache();
        self::assertEquals($writeTime, filemtime($this->gitIgnoreFile));
    }

    public function testCanRemoveEntry(): void
    {
        $lines = ['/line1', '/line2'];
        file_put_contents($this->gitIgnoreFile, implode("\n", $lines));
        $gitIgnore = new GitIgnore($this->gitIgnoreFile);
        $gitIgnore->removeEntry('line1');
        self::assertEquals(['/line2'], $gitIgnore->getEntries());
    }

    public function testCanAddMultipleEntries(): void
    {
        $gitIgnore = new GitIgnore($this->gitIgnoreFile);
        $gitIgnore->addMultipleEntries(['file1.txt', 'file2.txt']);
        self::assertSame(['/file1.txt', '/file2.txt'], $gitIgnore->getEntries());
    }

    public function testCanRemoveMultipleEntries(): void
    {
        $lines = ['/line1', '/line2'];
        file_put_contents($this->gitIgnoreFile, implode("\n", $lines));
        $gitIgnore = new GitIgnore($this->gitIgnoreFile);
        $gitIgnore->removeMultipleEntries(['line1', 'line2']);
        self::assertSame([], $gitIgnore->getEntries());
    }

    public function testForwardSlashIsPrePendedToPath(): void
    {
        $gitIgnore = new GitIgnore($this->gitIgnoreFile);
        $gitIgnore->addEntry('file1.txt');
        $gitIgnore->addEntry('/file2.txt');
        self::assertSame(['/file1.txt', '/file2.txt'], $gitIgnore->getEntries());
    }

    public function testDuplicatesRemoved(): void
    {
        $lines = ['/line1', '/line1'];
        file_put_contents($this->gitIgnoreFile, implode("\n", $lines));

        $gitIgnore = new GitIgnore($this->gitIgnoreFile);
        self::assertCount(1, $gitIgnore->getEntries());
    }

    public function testEmptyLinesNotRemoved(): void
    {
        $lines = ['/line1', '', '/line1'];
        file_put_contents($this->gitIgnoreFile, implode("\n", $lines));

        $gitIgnore = new GitIgnore($this->gitIgnoreFile);
        self::assertSame(['/line1', ''], $gitIgnore->getEntries());
    }
}
