<?php

namespace MagentoHackathon\Composer\Magento\Parser;

use ErrorException;
use SplFileObject;

/**
 * Parsers modman files
 * @see ModmanParserTest
 */
class ModmanParser implements Parser
{
    /**
     * The modman file
     */
    protected SplFileObject $file;

    public function __construct(string $modManFile)
    {
        $this->file = new SplFileObject($modManFile);
    }

    /**
     * @throws ErrorException
     */
    public function getMappings(): array
    {
        if (!$this->file->isReadable()) {
            throw new ErrorException(sprintf('modman file "%s" not readable', $this->file->getPathname()));
        }
        return $this->parseMappings();
    }

    /**
     * @throws ErrorException
     */
    protected function parseMappings(): array
    {
        $map = [];

        /**
         * @var int $line
         * @var string $row
         */
        foreach ($this->file as $line => $row) {
            $row = trim($row);
            if ('' === $row || in_array($row[0], ['#', '@'], true)) {
                continue;
            }
            $parts = preg_split('/\s+/', $row, -1, PREG_SPLIT_NO_EMPTY);

            if (!is_array($parts)) {
                continue;
            }

            if (count($parts) === 1) {
                $part = reset($parts);
                $map[] = [$part, $part];
            } elseif (is_int(count($parts) / 2)) {
                $partCountSplit = count($parts) / 2;
                $map[] = [
                    implode(' ', array_slice($parts, 0, $partCountSplit)),
                    implode(' ', array_slice($parts, $partCountSplit)),
                ];
            } else {
                throw new ErrorException(
                    sprintf('Invalid row on line %d has %d parts, expected 2', $line, count($parts)),
                );
            }
        }
        return $map;
    }
}
