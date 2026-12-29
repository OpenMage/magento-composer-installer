<?php

/**
 * Composer Magento Installer
 */

namespace MagentoHackathon\Composer\Magento\Parser;

use ErrorException;
use RuntimeException;
use SimpleXMLElement;
use SplFileObject;

/**
 * Parses Magento Connect 2.0 package.xml files
 *
 * Class PackageXmlParser
 * @package MagentoHackathon\Composer\Magento\Parser
 * @see PackageXmlParserTest
 */
class PackageXmlParser implements Parser
{
    /**
     * The package.xml file
     */
    protected SplFileObject $file;

    /**
     * @var array Map of package content types to path prefixes
     */
    protected array $targets = [];

    public function __construct(string $packageXmlFile)
    {
        $this->file = new SplFileObject($packageXmlFile);
    }

    /**
     * @throws ErrorException
     */
    public function getMappings(): array
    {
        if (!$this->file->isReadable()) {
            throw new ErrorException(sprintf('Package file "%s" not readable', $this->file->getPathname()));
        }
        return $this->parseMappings();
    }

    /**
     * @throws RuntimeException
     */
    protected function parseMappings(): array
    {
        $map = [];

        $package = simplexml_load_file($this->file->getPathname());
        if ($package === false) {
            return $map;
        }

        $packageXPath = $package->xpath('//contents/target');
        if ($packageXPath === false || is_null($packageXPath)) {
            return $map;
        }

        foreach ($packageXPath as $target) {
            try {
                $basePath = $this->getTargetPath($target);

                foreach ($target->children() as $child) {
                    foreach ($this->getElementPaths($child) as $elementPath) {
                        if (pathinfo($elementPath, PATHINFO_EXTENSION) === 'txt') {
                            continue;
                        }
                        $relativePath = str_replace('//', '/', $basePath . '/' . $elementPath);
                        //remove any trailing './' or '.' from the targets base-path.
                        if (str_starts_with($relativePath, './')) {
                            $relativePath = substr($relativePath, 2);
                        }
                        $map[] = [$relativePath, $relativePath];
                    }
                }
            } catch (RuntimeException) {
                // Skip invalid targets
                continue;
            }
        }
        return $map;
    }

    /**
     * @throws RuntimeException
     */
    protected function getTargetPath(SimpleXMLElement $target): string
    {
        $name = (string) $target->attributes()->name;
        $targets = $this->getTargetsDefinitions();
        if (! isset($targets[$name])) {
            throw new RuntimeException('Invalid target type ' . $name);
        }
        return $targets[$name];
    }

    protected function getTargetsDefinitions(): array
    {
        if ($this->targets === []) {
            $targets = simplexml_load_file(__DIR__ . '/../../../../../res/target.xml');
            if ($targets !== false) {
                foreach ($targets as $target) {
                    $attributes = $target->attributes();
                    $this->targets["{$attributes->name}"] = "{$attributes->uri}";
                }
            }
        }
        return $this->targets;
    }

    /**
     * @throws RuntimeException
     */
    protected function getElementPaths(SimpleXMLElement $element): array
    {
        $type = $element->getName();
        $name = $element->attributes()->name;
        $elementPaths = [];

        switch ($type) {
            case 'dir':
                if ($element->children() instanceof SimpleXMLElement) {
                    foreach ($element->children() as $child) {
                        foreach ($this->getElementPaths($child) as $elementPath) {
                            $elementPaths[] = $name == '.' ? $elementPath : $name . '/' . $elementPath;
                        }
                    }
                } else {
                    $elementPaths[] = $name;
                }
                break;

            case 'file':
                $elementPaths[] = $name;
                break;

            default:
                throw new RuntimeException('Unknown path type: ' . $type);
        }

        return $elementPaths;
    }
}
