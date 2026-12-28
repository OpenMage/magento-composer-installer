<?php

namespace MagentoHackathon\Composer\Magento;

/**
 * Class GitIgnore
 * @package MagentoHackathon\Composer\Magento
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 * @see GitIgnoreTest
 */
class GitIgnore
{
    protected array $lines = [];

    protected ?string $gitIgnoreLocation;

    protected bool $hasChanges = false;

    public function __construct(string $fileLocation)
    {
        $this->gitIgnoreLocation = $fileLocation;
        if (file_exists($fileLocation)) {
            $lines = file($fileLocation, FILE_IGNORE_NEW_LINES);
            if (is_array($lines)) {
                $this->lines = $this->removeDuplicates($lines);
            }
        }
    }

    public function addEntry(string $file): void
    {
        $file = $this->prependSlashIfNotExist($file);
        if (!in_array($file, $this->lines)) {
            $this->lines[] = $file;
        }
        $this->hasChanges = true;
    }

    public function addMultipleEntries(array $files): void
    {
        foreach ($files as $file) {
            $this->addEntry($file);
        }
    }

    public function removeEntry(string $file): void
    {
        $file = $this->prependSlashIfNotExist($file);
        $key = array_search($file, $this->lines, true);
        if (false !== $key) {
            unset($this->lines[$key]);
            $this->hasChanges = true;

            // renumber array
            $this->lines = array_values($this->lines);
        }
    }

    public function removeMultipleEntries(array $files): void
    {
        foreach ($files as $file) {
            $this->removeEntry($file);
        }
    }

    /**
     * @return array
     */
    public function getEntries(): bool|array
    {
        return $this->lines;
    }

    /**
     * Write the file
     */
    public function write(): void
    {
        if ($this->hasChanges && is_string($this->gitIgnoreLocation)) {
            file_put_contents($this->gitIgnoreLocation, implode("\n", $this->lines));
        }
    }

    /**
     * Prepend a forward slash to a path
     * if it does not already start with one.
     */
    private function prependSlashIfNotExist(string $file): string
    {
        return sprintf('/%s', ltrim($file, '/'));
    }

    /**
     * Removes duplicate patterns from the input array, without touching comments, line breaks etc.
     * Will remove the last duplicate pattern.
     */
    private function removeDuplicates(array $lines): array
    {
        // remove empty lines
        $duplicates = array_filter($lines);

        // remove comments
        $duplicates = array_filter($duplicates, function ($line): bool {
            return !str_starts_with($line, '#');
        });

        // check if duplicates exist
        if (count($duplicates) !== count(array_unique($duplicates))) {
            $duplicates = array_filter(array_count_values($duplicates), function (int $count): bool {
                return $count > 1;
            });

            // search from bottom to top
            $lines = array_reverse($lines);
            foreach ($duplicates as $duplicate => $count) {
                // remove all duplicates, except the first one
                for ($i = 1; $i < $count; $i++) {
                    $key = array_search($duplicate, $lines, true);
                    unset($lines[$key]);
                }
            }

            // restore original order
            $lines = array_values(array_reverse($lines));
        }

        return $lines;
    }
}
