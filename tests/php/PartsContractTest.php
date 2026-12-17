<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests;

use SilverShop\StorefrontComponents\Email\EmailStyles;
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
            // An email has no stylesheet: see testEmailsTakeTheirStylesFromOnePlace().
            if (!str_contains($path, '/parts/email/')) {
                $markup = (string) preg_replace('/<%--.*?--%>/s', '', $source);
                $this->assertDoesNotMatchRegularExpression('/<(style|script)\b|\sstyle=/i', $markup, $path);
            }
        }
    }

    public function testEmailsTakeTheirStylesFromOnePlace(): void
    {
        $styles = EmailStyles::create()->styles();
        $used = [];
        foreach ($this->find(dirname(__DIR__, 2) . '/parts/email', 'ss') as $path) {
            $markup = (string) preg_replace('/<%--.*?--%>/s', '', (string) file_get_contents($path));
            $this->assertDoesNotMatchRegularExpression('/<(script|svg|link)\b/i', $markup, $path);
            if (basename($path) !== 'EmailStyle.ss') {
                $this->assertDoesNotMatchRegularExpression('/<style\b/i', $markup, $path);
            }
            preg_match_all('/\sstyle="([^"]*)"/', $markup, $attributes);
            foreach ($attributes[1] as $attribute) {
                $rest = (string) preg_replace("/<%.*?%>|\\\$SilverShopEmailStyle\('[a-z-]+'\)/", '', $attribute);
                $this->assertSame('', $rest, $path);
            }
            preg_match_all("/SilverShopEmailStyle\('([a-z-]+)'\)/", $markup, $names);
            foreach ($names[1] as $name) {
                $this->assertArrayHasKey($name, $styles, $path);
                $used[$name] = true;
            }
            preg_match_all('/<table\b[^>]*>/', $markup, $tables);
            foreach ($tables[0] as $table) {
                $this->assertStringContainsString('role="presentation"', $table, $path);
            }
        }
        // In the sentence with the phone number and around a time.
        $this->assertSame(['nowrap'], array_values(array_diff(array_keys($styles), array_keys($used))), 'not used');
        $this->assertDoesNotMatchRegularExpression('/["\'&<>]/', implode('', $styles), 'they go in an attribute');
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

    /**
     * Composer only makes the folders public that the module lists: without this a part has no styles on a new install.
     */
    public function testTheStylesAndScriptsOfEveryPartArePublic(): void
    {
        $root = dirname(__DIR__, 2);
        $composer = json_decode((string) file_get_contents($root . '/composer.json'), true);
        $folders = array_map(
            static fn (string $path): string => substr($path, strlen($root) + 1),
            (array) glob($root . '/parts/*/client', GLOB_ONLYDIR)
        );

        $this->assertNotEmpty($folders);
        $this->assertSame([], array_values(array_diff($folders, $composer['extra']['expose'])));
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
