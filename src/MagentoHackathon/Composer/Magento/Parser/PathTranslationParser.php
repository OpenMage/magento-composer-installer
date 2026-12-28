<?php

namespace MagentoHackathon\Composer\Magento\Parser;

/**
 * Parser class supporting translating path mappings according to
 * the composer.json configuration.
 *
 * Class PathTranslationParser
 * @package MagentoHackathon\Composer\Magento\Parser
 */
class PathTranslationParser implements Parser
{
    /**
     * @var array Variants on each prefix that path mappings are checked
     * against.
     */
    protected array $pathPrefixVariants = ['', './'];

    /**
     * @var array Path mapping prefixes that need to be translated (i.e. to
     * use a public directory as the web server root).
     */
    protected array $pathPrefixTranslations = [];

    /**
     * Constructor. Sets the list of path translations to use.
     *
     * @param array $translations Path translations
     */
    public function __construct(protected Parser $parser, array $translations)
    {
        $this->pathPrefixTranslations = $this->createPrefixVariants($translations);
    }

    /**
     * Given an array of path mapping translations, combine them with a list
     * of starting variations. This is so that a translation for 'js' will
     * also match path mappings beginning with './js'.
     */
    protected function createPrefixVariants(array $translations): array
    {
        $newTranslations = [];
        foreach ($translations as $key => $value) {
            foreach ($this->pathPrefixVariants as $variant) {
                $newTranslations[$variant . $key] = $value;
            }
        }

        return $newTranslations;
    }

    /**
     * loop the mappings for the wrapped parser, check if any of the targets are for
     * directories that have been moved under the public directory. If so,
     * update the target paths to include 'public/'. As no standard Magento
     * path mappings should ever start with 'public/', and  path mappings
     * that already include the public directory should always have
     * js/skin/media paths starting with 'public/', it should be safe to call
     * multiple times on either.
     *
     * @return array Updated path mappings
     */
    public function getMappings(): array
    {
        $translatedMappings = [];
        foreach ($this->parser->getMappings() as $index => $mapping) {
            $translatedMappings[$index] = $mapping;
            foreach ($this->pathPrefixTranslations as $prefix => $translate) {
                if (str_starts_with($mapping[1], $prefix)) {
                    // replace the old prefix with the translated version
                    $translatedMappings[$index][1] = $translate . substr($mapping[1], strlen($prefix));
                    // should never need to translate a prefix more than once
                    // per path mapping
                    break;
                }
            }
        }

        return $translatedMappings;
    }
}
