<?php

/**
 * Composer Magento Installer
 */

namespace MagentoHackathon\Composer\Magento\Deploystrategy;

use Composer\Util\Filesystem;
use ErrorException;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Abstract deploy strategy
 */
abstract class DeploystrategyAbstract
{
    /**
     * The path mappings to map project's directories to OpenMage's directory structure
     */
    protected array $mappings = [];

    /**
     * The current mapping of the deployment iteration
     */
    protected array $currentMapping = [];

    /**
     * The List of entries which files should not get deployed
     */
    protected array $ignoredMappings = [];


    /**
     * The OpenMage installation's base directory
     */
    protected string $destDir;

    /**
     * The module's base directory
     */
    protected string $sourceDir;

    /**
     * If set overrides existing files
     */
    protected bool $isForced = false;

    /**
     * List of files/folders which were
     * created via any of the deployment methods
     */
    protected array $deployedFiles = [];

    /**
     * List of files/folders which were
     * remove via this remove operation
     */
    protected array $removedFiles = [];

    protected Filesystem $filesystem;

    /**
     * Constructor
     */
    public function __construct(string $sourceDir, string $destDir)
    {
        $this->destDir      = $destDir;
        $this->sourceDir    = $sourceDir;
        $this->filesystem   = new Filesystem();
    }

    /**
     * Executes the deployment strategy for each mapping
     */
    public function deploy(): DeploystrategyAbstract
    {
        $this->beforeDeploy();
        foreach ($this->getMappings() as $data) {
            [$source, $dest] = $data;
            $this->setCurrentMapping($data);
            $this->create($source, $dest);
        }
        $this->afterDeploy();
        return $this;
    }

    protected function beforeDeploy(): void {}

    protected function afterDeploy(): void {}

    /**
     * Removes the module's files in the given path from the target dir
     */
    public function clean(): DeploystrategyAbstract
    {
        $this->beforeClean();
        foreach ($this->getMappings() as $data) {
            [$source, $dest] = $data;
            $this->remove($source, $dest);
            $this->rmEmptyDirsRecursive(dirname($dest), $this->getDestDir());
        }
        $this->afterClean();
        return $this;
    }

    protected function beforeClean(): void {}

    protected function afterClean(): void {}

    /**
     * Returns the destination dir of the OpenMage module
     */
    protected function getDestDir(): string
    {
        return $this->destDir;
    }

    /**
     * Returns the current path of the extension
     */
    protected function getSourceDir(): string
    {
        return $this->sourceDir;
    }

    /**
     * If set overrides existing files
     */
    public function isForced(): bool
    {
        return $this->isForced;
    }

    /**
     * Setter for isForced property
     */
    public function setIsForced(bool $forced = true): void
    {
        $this->isForced = $forced;
    }

    /**
     * Returns the path mappings to map project's directories to OpenMage's directory structure
     */
    public function getMappings(): array
    {
        return $this->mappings;
    }

    /**
     * Sets path mappings to map project's directories to OpenMage's directory structure
     */
    public function setMappings(array $mappings): void
    {
        $this->mappings = $mappings;
    }

    /**
     * Gets the current mapping used on the deployment iteration
     */
    public function getCurrentMapping(): array
    {
        return $this->currentMapping;
    }

    /**
     * Sets the current mapping used on the deployment iteration
     */
    public function setCurrentMapping(array $mapping): void
    {
        $this->currentMapping = $mapping;
    }


    /**
     * sets the current ignored mappings
     */
    public function setIgnoredMappings(array $ignoredMappings): void
    {
        $this->ignoredMappings = $ignoredMappings;
    }

    /**
     * gets the current ignored mappings
     */
    public function getIgnoredMappings(): array
    {
        return $this->ignoredMappings;
    }
    protected function isDestinationIgnored(string $destination): bool
    {
        $destination = '/' . $destination;
        $destination = str_replace('/./', '/', $destination);
        $destination = str_replace('//', '/', $destination);
        foreach ($this->ignoredMappings as $ignored) {
            if (str_starts_with($ignored, $destination)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Add a key value pair to mapping
     */
    public function addMapping(string $key, string $value): void
    {
        $this->mappings[] = [$key, $value];
    }

    protected function removeLeadingSlash(string $path): string
    {
        return ltrim($path, '\\/');
    }

    protected function removeTrailingSlash(string $path): string
    {
        return rtrim($path, '\\/');
    }

    protected function removeLeadingAndTrailingSlash(string $path): string
    {
        return trim($path, '\\/');
    }

    /**
     * Normalize mapping parameters using a glob wildcard.
     *
     * Delegate the creation of the module's files in the given destination.
     *
     * @throws ErrorException
     */
    public function create(string $source, string $dest): bool
    {
        if ($this->isDestinationIgnored($dest)) {
            return false;
        }

        $sourcePath = $this->getSourceDir() . '/' . $this->removeLeadingSlash($source);
        $destPath = $this->getDestDir() . '/' . $this->removeLeadingSlash($dest);

        /* List of possible cases, keep around for now, might come in handy again

        Assume app/etc exists, app/etc/a does not exist unless specified differently

        dir app/etc/a/ --> link app/etc/a to dir
        dir app/etc/a  --> link app/etc/a to dir
        dir app/etc/   --> link app/etc/dir to dir
        dir app/etc    --> link app/etc/dir to dir

        dir/* app/etc     --> for each dir/$file create a target link in app/etc
        dir/* app/etc/    --> for each dir/$file create a target link in app/etc
        dir/* app/etc/a   --> for each dir/$file create a target link in app/etc/a
        dir/* app/etc/a/  --> for each dir/$file create a target link in app/etc/a

        file app/etc    --> link app/etc/file to file
        file app/etc/   --> link app/etc/file to file
        file app/etc/a  --> link app/etc/a to file
        file app/etc/a  --> if app/etc/a is a file throw exception unless force is set, in that case rm and see above
        file app/etc/a/ --> link app/etc/a/file to file regardless if app/etc/a exists or not

        */

        // Create target directory if it ends with a directory separator
        if (!file_exists($destPath) && in_array(substr($destPath, -1), ['/', '\\'], true) && !is_dir($sourcePath)) {
            mkdir($destPath, 0777, true);
            $destPath = $this->removeTrailingSlash($destPath);
        }

        // If source doesn't exist, check if it's a glob expression, otherwise we have nothing we can do
        if (!file_exists($sourcePath)) {
            // Handle globing
            $matches = glob($sourcePath);
            if (!empty($matches)) {
                foreach ($matches as $match) {
                    $absolutePath           = sprintf('%s/%s', $this->removeTrailingSlash($destPath), basename($match));
                    $relativeDestination    = substr($absolutePath, strlen($this->getDestDir())); //strip off dest dir
                    $relativeDestination    = $this->removeLeadingSlash($relativeDestination);
                    $relativeSource         = substr($match, strlen($this->getSourceDir()) + 1);

                    $this->create($relativeSource, $relativeDestination);
                }
                return true;
            }

            // Source file isn't a valid file or glob
            throw new ErrorException("Source $sourcePath does not exist");
        }
        return $this->createDelegate($source, $dest);
    }

    /**
     * Remove (unlink) the destination file
     *
     * @throws ErrorException
     */
    public function remove(string $source, string $dest): void
    {
        $sourcePath = $this->getSourceDir() . '/' . ltrim($this->removeTrailingSlash($source), '\\/');
        $destPath = $this->getDestDir() . '/' . ltrim($dest, '\\/');

        // If source doesn't exist, check if it's a glob expression, otherwise we have nothing we can do
        if (!file_exists($sourcePath)) {
            // Handle globing
            $matches = glob($sourcePath);
            if (!empty($matches)) {
                foreach ($matches as $match) {
                    $newDest = substr($destPath . '/' . basename($match), strlen($this->getDestDir()));
                    $newDest = ltrim($newDest, ' \\/');
                    $this->remove(substr($match, strlen($this->getSourceDir()) + 1), $newDest);
                }
            }
            return;
        }

        // MP Avoid removing whole folders in case the modman file is not 100% well-written
        // e.g. app/etc/modules/Testmodule.xml  app/etc/modules/ installs correctly,
        // but would otherwise delete the whole app/etc/modules folder!
        if (basename($sourcePath) !== basename($destPath)) {
            $destPath .= '/' . basename($source);
        }
        $this->filesystem->remove($destPath);
        $this->addRemovedFile($destPath);
    }

    /**
     * Remove an empty directory branch up to $stopDir, or stop at the first non-empty parent.
     */
    public function rmEmptyDirsRecursive(string $dir, ?string $stopDir = null): void
    {
        $absoluteDir = $this->getDestDir() . '/' . $dir;
        if (is_dir($absoluteDir)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($absoluteDir, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );

            if (iterator_count($iterator) > 0) {
                // The directory contains something, do not remove
                return;
            }

            // RecursiveIteratorIterator have opened handle on $absoluteDir
            // that cause Windows to block the directory and not remove it until
            // the iterator will be destroyed.
            unset($iterator);

            // The specified directory is empty
            if (@rmdir($absoluteDir)) {
                // If the parent directory doesn't match the $stopDir, and it's empty, remove it, too
                $parentDir = dirname($dir);
                $absoluteParentDir = $this->getDestDir() . '/' . $parentDir;
                if (!isset($stopDir) || (realpath($stopDir) !== realpath($absoluteParentDir))) {
                    // Remove the parent directory if it is empty
                    $this->rmEmptyDirsRecursive($parentDir);
                }
            }
        }
    }

    /**
     * Create the module's files in the given destination.
     *
     * NOTE: source and dest have to be passed as relative directories, like they are listed in the mapping
     */
    abstract protected function createDelegate(string $source, string $dest): bool;

    /**
     * Add a file/folder to the list of deployed files
     */
    public function addDeployedFile(string $file): void
    {
        $destination = str_replace('\\', '/', $this->getDestDir());
        //strip of destination deploy
        $quoted = preg_quote($destination, '/');
        $file   = preg_replace(sprintf('/^%s/', $quoted), '', $file);
        $this->deployedFiles[] = $file;
    }

    /**
     * Add a file/folder to the list of removed files
     */
    public function addRemovedFile(string $file): void
    {
        //strip of destination deploy location
        $file = preg_replace(sprintf('/^%s/', preg_quote($this->getDestDir(), '/')), '', $file);
        $this->removedFiles[] = $file;
    }

    /**
     * Get all the deployed files
     */
    public function getDeployedFiles(): array
    {
        return array_unique($this->deployedFiles);
    }

    /**
     * Get all the removed files
     */
    public function getRemovedFiles(): array
    {
        return $this->removedFiles;
    }
}
