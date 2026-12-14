<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\View;

use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\View\SSViewer;

/**
 * The places on a page where modules and the site show something, from a part's list of blocks: which template, in
 * which place, in which order and when. The product page and the account pages share it.
 *
 * A block in the list has:
 * - `place`: where on the page;
 * - `sort`: the order within the place, from low to high;
 * - `template`: shows the block. A block that shows nothing leaves nothing behind, so a heading belongs in the
 *   template;
 * - `when`: optional, a method or field that must have a value, as in `<% if $Brand %>`. A module that isn't installed
 *   doesn't have it, so its block is skipped.
 *
 * A site changes a value of a block (`sort: 5`) or leaves one out with false.
 */
final class Blocks
{
    /**
     * @var array<string, string> HTML by name
     */
    private array $blocks = [];

    /**
     * @param array<string, array<string, mixed>> $settings the list, see {@see self::sorted()}
     * @param ModelData $scope what each block's template is rendered with
     * @param list<ModelData> $subjects asked in this order for `when`: the first that has such a method or field
     *                                  answers, otherwise the last one
     * @param array<string, mixed> $data more for the templates, besides `$BlockName`
     */
    public function __construct(
        private readonly array $settings,
        private readonly ModelData $scope,
        private readonly array $subjects,
        private readonly array $data = []
    ) {
    }

    /**
     * A part's list without the blocks that are left out, in order.
     *
     * @return array<string, array<string, mixed>> by name
     */
    public static function sorted(mixed $list): array
    {
        $blocks = array_filter((array) $list, is_array(...));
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
        foreach ($this->settings as $name => $settings) {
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
        return $this->blocks[$name] ??= $this->render($name, $this->settings[$name] ?? []);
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
        $html = trim((string) $this->scope->renderWith($template, ['BlockName' => $name] + $this->data));

        // Silverstripe can write the name of each template in the page, also of one that shows nothing.
        return trim((string) preg_replace('/<!--.*?-->/s', '', $html)) === '' ? '' : $html;
    }

    /**
     * Whether there is a value for this. A page answers only for its own methods and those of its extensions: through
     * its record it says it has every method that a record of another kind has once such a record was shown.
     */
    private function has(string $name): bool
    {
        return self::ask($this->subjects, $name);
    }

    /**
     * Whether there is a value for this: the first of the subjects that has such a method or field answers, otherwise
     * the last one.
     *
     * @param list<ModelData> $subjects
     */
    public static function ask(array $subjects, string $name): bool
    {
        $last = count($subjects) - 1;
        foreach ($subjects as $index => $subject) {
            if ($index === $last || self::owns($subject, $name)) {
                return $subject->hasValue($name);
            }
        }

        return false;
    }

    private static function owns(ModelData $subject, string $name): bool
    {
        if (method_exists($subject, $name) || ($subject instanceof DataObject && $subject->hasField($name))) {
            return true;
        }
        foreach ($subject->getExtensionInstances() as $extension) {
            if (method_exists($extension, $name)) {
                return true;
            }
        }

        return false;
    }
}
