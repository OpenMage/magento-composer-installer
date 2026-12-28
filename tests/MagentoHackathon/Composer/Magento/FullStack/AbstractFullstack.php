<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\FullStack;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

abstract class AbstractFullstack extends TestCase
{
    private static $composerCommandPath;

    protected static $processLogCounter = 1;

    protected static function getBasePath(): string
    {
        return str_replace('\\', '/', realpath(__DIR__ . '/../../../../FullStackTest'));
    }

    protected static function getProjectRoot(): string
    {
        return str_replace('\\', '/', realpath(__DIR__ . '/../../../../..'));
    }

    private static function resolveComposerCommand(): string
    {
        if (self::runInProjectRoot('./composer.phar --version')->getExitCode() === 0) {
            return 'composer.phar';
        }
        return 'composer';
    }

    protected static function getComposerCommand(): string
    {
        self::$composerCommandPath ??= self::resolveComposerCommand();
        return self::$composerCommandPath;
    }

    protected static function getComposerArgs(): string
    {
        return '--prefer-dist --no-dev --no-progress --no-interaction --profile -vvv';
    }

    protected static function logProcessOutput(Process $process, $name = null)
    {
        if ($name === null) {
            $name = self::$processLogCounter;
            self::$processLogCounter++;
        }
        $classParts = explode('\\', static::class);
        $class = end($classParts);

        $log = sprintf('%s/%s_%sOutput.log', self::getBasePath(), $class, $name);
        $log = str_replace('\\', '/', $log);

        file_put_contents(
            $log,
            sprintf("%s\n\n%s", $process->getCommandLine(), $process->getOutput()),
        );
    }

    public function assertProcess(Process $process)
    {
        $message = 'process for <code>' . $process->getCommandLine() .
            '</code> exited with ' . $process->getExitCode() . ': ' . $process->getExitCodeText() .
            'from class ' . static::class;
        $message .= PHP_EOL . 'Error Message:' . PHP_EOL . $process->getErrorOutput();
        $message .= PHP_EOL . 'Output:' . PHP_EOL . $process->getOutput();
        self::assertEquals(0, $process->getExitCode(), $message);
    }

    protected static function printProcessMessageIfError(Process $process)
    {
        if ($process->getExitCode() !== 0) {
            $message = sprintf(
                'process for <code>%s</code> exited with %s: %s%sError Message:%s%s%sOutput:%s%s',
                $process->getCommandLine(),
                $process->getExitCode(),
                $process->getExitCodeText(),
                PHP_EOL,
                PHP_EOL,
                $process->getErrorOutput(),
                PHP_EOL,
                PHP_EOL,
                $process->getOutput(),
            );
            echo $message;
        }
    }

    protected static function runInProjectRoot(string $command): Process
    {
        $process = Process::fromShellCommandline($command, self::getProjectRoot());
        $process->run();
        return $process;
    }
}
