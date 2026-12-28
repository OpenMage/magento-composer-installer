<?php

namespace MagentoHackathon\Composer\Magento\Patcher;

use Composer\IO\NullIO;
use Composer\IO\IOInterface;
use DomainException;
use MagentoHackathon\Composer\Magento\ProjectConfig;

/**
 * @see BootstrapTest
 */
class Bootstrap
{
    /**
     * String inserted as a PHP comment, before and after the patch code.
     */
    public const PATCH_MARK = 'AUTOLOADER PATCH';

    private readonly ProjectConfig $config;

    private IOInterface|NullIO|null $io = null;

    private string $mageClassFilePath;

    /**
     * @param string $mageClassFilePath Path to the Mage.php file which the patch will be applied on.
     */
    private function __construct(string $mageClassFilePath, ProjectConfig $config)
    {
        $this->setMageClassFilePath($mageClassFilePath);
        $this->config = $config;
    }

    public static function fromConfig(ProjectConfig $config): self
    {
        return new self($config->getMagentoRootDir() . '/app/Mage.php', $config);
    }

    /**
     * @throws DomainException
     */
    private function getMageClassFilePath(): string
    {
        $mageFileCheck = true;
        $message = '';

        if (!is_file($this->mageClassFilePath)) {
            $message = "{$this->mageClassFilePath} is not a file.";
            $mageFileCheck = false;
        } elseif (!is_readable($this->mageClassFilePath)) {
            $message = "{$this->mageClassFilePath} is not readable.";
            $mageFileCheck = false;
        } elseif (!is_writable($this->mageClassFilePath)) {
            $message = "{$this->mageClassFilePath} is not writable.";
            $mageFileCheck = false;
        }

        if (!$mageFileCheck) {
            throw new DomainException($message);
        }

        return $this->mageClassFilePath;
    }

    /**
     * Path to the Mage.php file which the patch will be applied on.
     */
    private function setMageClassFilePath(string $mageClassFilePath): void
    {
        $this->mageClassFilePath = $mageClassFilePath;
    }

    private function isPatchAlreadyApplied(): bool
    {
        return str_contains((string) file_get_contents($this->getMageClassFilePath()), self::PATCH_MARK);
    }

    public function canApplyPatch(): bool
    {
        // check the config first
        if (!$this->config->mustApplyBootstrapPatch()) {
            $message = '<comment>Magento autoloader patching skipped because of configuration flag</comment>';
            $result = false;
        } elseif ($this->isPatchAlreadyApplied()) {
            $message = "<comment>{$this->getMageClassFilePath()} was already patched</comment>";
            $result = false;
        } else {
            $result = true;
            $message = "<info>Autoloader patch to {$this->getMageClassFilePath()} was applied successfully</info>";
        }

        $this->getIo()->write($message);

        return $result;
    }

    public function patch(): bool
    {
        return $this->canApplyPatch() && $this->writeComposerAutoloaderPatch();
    }

    protected function getAppPath(): string
    {
        return $this->config->getMagentoRootDir() . '/app';
    }

    protected function writeComposerAutoloaderPatch(): bool
    {
        $mageFileContent = file($this->getMageClassFilePath());

        $mageFileBootstrapPart = '';
        $mageFileClassDeclarationPart = '';
        $isBootstrapPart = true;

        if ($mageFileContent !== false) {
            foreach ($mageFileContent as $row) {
                if ($isBootstrapPart) {
                    $mageFileBootstrapPart .= $row;
                } else {
                    $mageFileClassDeclarationPart .= $row;
                }
                if (str_starts_with($row, 'Varien_Autoload')) {
                    $isBootstrapPart = false;
                }
            }
        }

        $mageFileReplacement = $mageFileBootstrapPart . PHP_EOL
                             . $this->getAutoloaderPatchString() . PHP_EOL
                             . $mageFileClassDeclarationPart;

        return file_put_contents($this->getMageClassFilePath(), $mageFileReplacement) !== false;
    }

    public function setIo(IOInterface $io): void
    {
        $this->io = $io;
    }

    public function getIo(): IOInterface
    {
        if (!$this->io instanceof IOInterface) {
            $this->io = new NullIO();
        }
        return $this->io;
    }

    private function getAutoloaderPatchString(): string
    {
        $patchMark = self::PATCH_MARK;

        // get the vendor folder name from Config, in case it's changed
        $vendorFolderName = basename($this->config->getVendorDir());

        $autoloadPhp = $vendorFolderName . '/autoload.php';

        return <<<PATCH
/** $patchMark **/
if (file_exists(\$autoloaderPath = BP . DS . '{$autoloadPhp}') ||
    file_exists(\$autoloaderPath = BP . DS . '../{$autoloadPhp}')
) {
    require \$autoloaderPath;
}
/** $patchMark **/
PATCH;
    }
}
