<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests;

use SilverStripe\Dev\SapphireTest;
use SilverStripe\TemplateEngine\SSTemplateParser;
use Symfony\Component\Yaml\Yaml;

/**
 * The fixed structure every part in parts/ keeps, so a part fits any site and can move to another module.
 */
class PartsContractTest extends SapphireTest
{
    protected $usesDatabase = false;

    private const LANGUAGES = ['en', 'nl', 'de', 'fr', 'it', 'es'];

    public function testTemplatesCompileAndHoldNoStylesOrScripts(): void
    {
        $parser = new SSTemplateParser();
        foreach ($this->files('ss') as $path) {
            $source = (string) file_get_contents($path);
            $parser->compileString($source, $path);
            $markup = (string) preg_replace('/<%--.*?--%>/s', '', $source);
            $this->assertDoesNotMatchRegularExpression('/<(style|script)\b|\sstyle=/i', $markup, $path);
        }
    }

    public function testTemplatesOnlyUseShopClasses(): void
    {
        foreach ($this->files('ss') as $path) {
            $markup = (string) preg_replace('/<%.*?%>/s', ' ', (string) file_get_contents($path));
            preg_match_all('/\sclass="([^"]*)"/', $markup, $matches);
            foreach ($matches[1] as $classes) {
                foreach ((array) preg_split('/\s+/', trim($classes)) as $class) {
                    if ($class !== '' && $class[0] !== '$') {
                        $this->assertStringStartsWith('silvershop-', (string) $class, $path);
                    }
                }
            }
        }
    }

    public function testStylesStayInsideTheShop(): void
    {
        foreach ($this->files('css') as $path) {
            $css = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents($path));
            $this->assertDoesNotMatchRegularExpression('/\d(rem)\b/', $css, $path . ' uses rem');
            $this->assertStringNotContainsString('!important', $css, $path);
            $css = (string) preg_replace('/@(property|keyframes)[^{]*\{(?:[^{}]|\{[^{}]*\})*\}/', '', $css);
            preg_match_all('/([^{};]+)\{/', $css, $matches);
            foreach ($matches[1] as $selector) {
                $selector = trim($selector);
                if ($selector === '' || $selector[0] === '@' || $selector === ':where(:root)') {
                    continue;
                }
                $this->assertStringContainsString('.silvershop-', $selector, $path);
                preg_match_all('/\.([a-zA-Z_-][\w-]*)/', $selector, $classes);
                foreach ($classes[1] as $class) {
                    $this->assertStringStartsWith('silvershop-', $class, $path . ': ' . $selector);
                }
            }
        }
    }

    public function testEveryTextOfOurOwnIsTranslated(): void
    {
        $keys = [];
        foreach ([...$this->files('ss'), ...$this->phpFiles()] as $path) {
            preg_match_all(
                "/SilverShop\\\\+Storefront\\.(\\w+)/",
                (string) file_get_contents($path),
                $matches
            );
            $keys = array_merge($keys, $matches[1]);
        }
        $keys = array_unique($keys);
        $this->assertNotEmpty($keys);

        foreach (self::LANGUAGES as $language) {
            $data = Yaml::parseFile(dirname(__DIR__, 2) . '/lang/' . $language . '.yml');
            $known = array_keys($data[$language]['SilverShop\Storefront'] ?? []);
            $this->assertSame([], array_values(array_diff($keys, $known)), 'Missing in ' . $language);
        }
    }

    /**
     * @return list<string>
     */
    private function files(string $extension): array
    {
        return $this->find(dirname(__DIR__, 2) . '/parts', $extension);
    }

    /**
     * @return list<string>
     */
    private function phpFiles(): array
    {
        return $this->find(dirname(__DIR__, 2) . '/src', 'php');
    }

    /**
     * @return list<string>
     */
    private function find(string $directory, string $extension): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->getExtension() === $extension) {
                $files[] = $file->getPathname();
            }
        }
        sort($files);
        $this->assertNotEmpty($files);

        return $files;
    }
}
