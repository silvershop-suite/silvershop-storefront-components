<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests;

use SilverStripe\Core\Manifest\ModuleLoader;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\TemplateEngine\SSTemplateParser;

/**
 * Guards the templates on a site that has only core and this module installed (as in CI).
 */
class TemplatesTest extends SapphireTest
{
    protected $usesDatabase = false;

    public function testEveryTemplateCompiles(): void
    {
        $parser = new SSTemplateParser();
        foreach ($this->templateFiles() as $relative => $path) {
            $compiled = $parser->compileString((string) file_get_contents($path), $relative);
            $this->assertNotSame('', $compiled, $relative . ' compiles to nothing');
        }
    }

    /**
     * `<% include %>` of a template that doesn't exist throws, so a template that belongs to another (optional)
     * module may only be included inside an `<% if $ModuleExists('vendor/module') %>` block.
     */
    public function testIncludesOfOptionalModulesAreGuarded(): void
    {
        $unguarded = [];
        foreach ($this->templateFiles() as $relative => $path) {
            $source = (string) file_get_contents($path);
            preg_match_all('/<%\s*(if|else_if|else|end_if|include)\b([^%]*)%>/', $source, $tags, PREG_SET_ORDER);
            $stack = [];
            foreach ($tags as $tag) {
                [$keyword, $body] = [$tag[1], trim($tag[2])];
                if ($keyword === 'if') {
                    $stack[] = str_contains($body, 'ModuleExists(');
                } elseif ($keyword === 'end_if') {
                    array_pop($stack);
                } elseif ($keyword === 'include') {
                    $target = (string) preg_split('/\s+/', $body)[0];
                    if (!$this->templateExists($target) && !in_array(true, $stack, true)) {
                        $unguarded[] = $relative . ' includes ' . $target;
                    }
                }
            }
        }
        $this->assertSame([], $unguarded, 'Includes of templates that are not installed must be guarded');
    }

    public function testEveryIncludeOfThisModuleExists(): void
    {
        $missing = [];
        foreach ($this->templateFiles() as $relative => $path) {
            $source = (string) file_get_contents($path);
            preg_match_all('/<%\s*include\s+(SilverShop[\\\\\/]Storefront[\\\\\/][^\s%]+)/', $source, $m);
            foreach ($m[1] as $target) {
                if (!is_file($this->templatesDir() . '/' . str_replace('\\', '/', $target) . '.ss')) {
                    $missing[] = $relative . ' includes ' . $target;
                }
            }
        }
        $this->assertSame([], $missing);
    }

    /**
     * @return array<string, string> path relative to templates/ => absolute path
     */
    private function templateFiles(): array
    {
        $dir = $this->templatesDir();
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->getExtension() === 'ss') {
                $files[substr($file->getPathname(), strlen($dir) + 1)] = $file->getPathname();
            }
        }
        ksort($files);
        $this->assertNotEmpty($files);
        return $files;
    }

    private function templatesDir(): string
    {
        return dirname(__DIR__, 2) . '/templates';
    }

    /**
     * Whether an include target exists in this module or any installed module (as `A/B/C` or as `A/B/Includes/C`,
     * which an include also looks up).
     */
    private function templateExists(string $target): bool
    {
        $parts = explode('/', str_replace('\\', '/', $target));
        $name = array_pop($parts);
        $candidates = [
            implode('/', array_merge($parts, [$name])),
            implode('/', array_merge($parts, ['Includes', $name])),
        ];
        $dirs = [$this->templatesDir()];
        foreach (ModuleLoader::inst()->getManifest()->getModules() as $module) {
            // Modules that are only here for the tests count as not installed.
            if ($module->getName() === 'silvershop/core' || str_starts_with($module->getName(), 'silverstripe/')) {
                $dirs[] = $module->getPath() . '/templates';
            }
        }
        foreach ($dirs as $dir) {
            foreach ($candidates as $candidate) {
                if (is_file($dir . '/' . ltrim($candidate, '/') . '.ss')) {
                    return true;
                }
            }
        }
        return false;
    }
}
