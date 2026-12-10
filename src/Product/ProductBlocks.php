<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Page\ProductController;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\View\SSViewer;

/**
 * The blocks in {@see ProductPart}'s list on one product page. Each is rendered once; one without anything to show
 * leaves nothing behind.
 */
final class ProductBlocks
{
    /**
     * @var \WeakMap<ProductController, self>|null
     */
    private static ?\WeakMap $pages = null;

    /**
     * @var array<string, string> HTML by name
     */
    private array $blocks = [];

    private function __construct(private readonly ProductController $page)
    {
    }

    public static function of(ProductController $page): self
    {
        self::$pages ??= new \WeakMap();

        return self::$pages[$page] ??= new self($page);
    }

    /**
     * The list without the blocks that are left out, in order.
     *
     * @return array<string, array<string, mixed>> by name
     */
    public static function settings(): array
    {
        $blocks = array_filter((array) ProductPart::config()->get('blocks'), is_array(...));
        uasort($blocks, static fn (array $a, array $b): int => (int) ($a['sort'] ?? 0) <=> (int) ($b['sort'] ?? 0));

        return $blocks;
    }

    /**
     * Name and HTML of the blocks in this place that have something to show.
     *
     * @return ArrayList<ArrayData>
     */
    public function in(string $place): ArrayList
    {
        $blocks = ArrayList::create();
        foreach (self::settings() as $name => $settings) {
            if (($settings['place'] ?? '') === $place && $this->html($name) !== '') {
                $blocks->push(ArrayData::create([
                    'Name' => $name,
                    'HTML' => DBField::create_field('HTMLFragment', $this->html($name)),
                ]));
            }
        }

        return $blocks;
    }

    public function html(string $name): string
    {
        return $this->blocks[$name] ??= $this->render($name, self::settings()[$name] ?? []);
    }

    public static function isTemplate(string $template): bool
    {
        return SSViewer::create($template)->getTemplateEngine()->hasTemplate($template);
    }

    /**
     * @param array<string, mixed> $settings
     */
    private function render(string $name, array $settings): string
    {
        $template = (string) ($settings['template'] ?? '');
        $when = (string) ($settings['when'] ?? '');
        if (
            $template === ''
            || ($when !== '' && !$this->has($when))
            || !self::isTemplate($template)
        ) {
            return '';
        }
        $html = trim((string) $this->page->renderWith($template, ['BlockName' => $name]));

        // Silverstripe can write the name of each template in the page, also of one that shows nothing.
        return trim((string) preg_replace('/<!--.*?-->/s', '', $html)) === '' ? '' : $html;
    }

    /**
     * Whether the page or the product has a value for this. A method that only another kind of product has isn't there:
     * a page says it has those too, once that product was on a card.
     */
    private function has(string $name): bool
    {
        $isOfPage = method_exists($this->page, $name);
        foreach ($this->page->getExtensionInstances() as $extension) {
            $isOfPage = $isOfPage || method_exists($extension, $name);
        }

        return ($isOfPage ? $this->page : $this->page->data())->hasValue($name);
    }
}
