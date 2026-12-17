<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Compare;

use SilverShop\Comparison\Model\Feature;
use SilverShop\Comparison\Model\FeatureGroup;
use SilverShop\Comparison\Model\ProductFeatureValue;
use SilverShop\Comparison\Pagetypes\ProductComparisonPage;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\CardList;
use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Control\Session;
use SilverStripe\i18n\i18n;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ModelData;

/**
 * What this visitor compares (`$SilverShopCompare` in a template): the products in the order they were chosen, and
 * their features in rows. silvershop/comparison keeps the choice in the session.
 *
 * @phpstan-type Cell array{Type: string, Text: string}
 */
class Comparison extends ModelData
{
    private const SESSION = 'ProductComparisons';

    private ?ProductComparisonPage $page = null;

    private bool $isPageKnown = false;

    /**
     * @var ArrayList<Product>|null
     */
    private ?ArrayList $products = null;

    /**
     * @var ArrayList<ArrayData>|null
     */
    private ?ArrayList $groups = null;

    /**
     * The choice that the products and groups above belong to: it can change during the request.
     */
    private string $knownFor = '';

    public function page(): ?ProductComparisonPage
    {
        if (!$this->isPageKnown) {
            $this->page = ProductComparisonPage::get()->first();
            $this->isPageKnown = true;
        }

        return $this->page;
    }

    /**
     * @return list<int>
     */
    public function chosen(): array
    {
        $ids = explode(',', (string) $this->session()?->get(self::SESSION));

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    /**
     * Compare these products instead: only those there are, and no more than fit.
     *
     * @param array<int|string> $ids
     */
    public function choose(array $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $there = $ids === [] ? [] : array_map('intval', Product::get()->byIDs($ids)->column('ID'));
        $ids = array_values(array_intersect($ids, $there));
        $max = $this->Max();
        $this->session()?->set(self::SESSION, implode(',', $max ? array_slice($ids, 0, $max) : $ids));
    }

    /**
     * How many fit, 0 for no limit.
     */
    public function Max(): int
    {
        return max(0, (int) ProductComparisonPage::config()->get('max_product_comparisons'));
    }

    /**
     * @return ArrayList<Product>
     */
    public function Products(): ArrayList
    {
        $chosen = $this->chosen();
        $this->forgetOthers(implode(',', $chosen));
        if ($this->products === null) {
            $products = [];
            if ($chosen !== []) {
                foreach (CardList::of(Product::get()->byIDs($chosen)) as $product) {
                    $products[(int) array_search((int) $product->ID, $chosen, true)] = $product;
                }
                ksort($products);
            }
            $this->products = ArrayList::create(array_values($products));
        }

        return $this->products;
    }

    public function Count(): int
    {
        return $this->Products()->count();
    }

    /**
     * The products' IDs, for the script: "29,38".
     */
    public function IDs(): string
    {
        return implode(',', $this->Products()->column('ID'));
    }

    public function IsFull(): bool
    {
        return $this->Max() > 0 && $this->Count() >= $this->Max();
    }

    public function SlotsLeft(): int
    {
        return max(0, $this->Max() - $this->Count());
    }

    /**
     * The empty places next to the products: IsFirst.
     *
     * @return ArrayList<ArrayData>
     */
    public function Slots(): ArrayList
    {
        $slots = ArrayList::create();
        for ($i = 0; $i < $this->SlotsLeft(); $i++) {
            $slots->push(ArrayData::create(['IsFirst' => $i === 0]));
        }

        return $slots;
    }

    /**
     * Columns with a product or a place for one.
     */
    public function Columns(): int
    {
        return $this->Count() + $this->SlotsLeft();
    }

    /**
     * "2 of 4", or "2 products" without a limit.
     */
    public function CountLabel(): string
    {
        return $this->Max()
            ? _t(
                'SilverShop\Storefront.CompareCountOfMax',
                '{count} of {max}',
                ['count' => $this->Count(), 'max' => $this->Max()]
            )
            : $this->ProductsLabel();
    }

    public function ProductsLabel(): string
    {
        return _t(
            'SilverShop\Storefront.BrandProductCount',
            '{count} product|{count} products',
            ['count' => $this->Count()]
        );
    }

    public function Link(?string $action = null): string
    {
        return (string) $this->page()?->Link($action);
    }

    /**
     * Opens the page with the same products for somebody else.
     */
    public function ShareLink(): string
    {
        $link = Controller::join_links($this->Link(), '?products=' . str_replace(',', '-', $this->IDs()));

        return (string) Director::absoluteURL($link);
    }

    public function ClearLink(): string
    {
        return Controller::join_links($this->Link(), '?products=');
    }

    public function ShopLink(): string
    {
        return Controller::join_links(Director::baseURL(), '/');
    }

    /**
     * The features of the products in their groups: Title, Note ("2 of 3 differ"), IsSame and Rows. A row has Title,
     * IsSame and Cells, one for each product: Type (yes, no, text or none) and Text.
     *
     * @return ArrayList<ArrayData>
     */
    public function Groups(): ArrayList
    {
        $this->Products();

        return $this->groups ??= $this->describe();
    }

    /**
     * "4 of 5 rows differ". Empty when there is nothing to compare.
     */
    public function DifferencesLabel(): string
    {
        $rows = [];
        foreach ($this->Groups() as $group) {
            $rows = [...$rows, ...$group->Rows->toArray()];
        }
        if ($rows === [] || $this->Count() < 2) {
            return '';
        }

        return _t(
            'SilverShop\Storefront.CompareRowsDiffer',
            '{count} of {total} rows differ',
            ['count' => self::differences($rows), 'total' => count($rows)]
        );
    }

    /**
     * @return ArrayList<ArrayData>
     */
    private function describe(): ArrayList
    {
        [$features, $values] = $this->features();
        $list = ArrayList::create();
        foreach ($this->inGroups(array_keys($features)) as $id => ['Title' => $title, 'Features' => $ids]) {
            $rows = [];
            foreach ($ids as $feature) {
                $rows[] = $this->row($features[$feature], $values[$feature]);
            }
            $differences = self::differences($rows);
            $list->push(ArrayData::create([
                'ID' => $id,
                'Title' => $title,
                'Note' => $this->note($differences, count($rows)),
                'IsSame' => $differences === 0,
                'Rows' => ArrayList::create($rows),
            ]));
        }

        return $list;
    }

    /**
     * The features these products have, by ID in the order of the products' own lists, and their values by feature and
     * product: asked at once.
     *
     * @return array{array<int, Feature>, array<int, array<int, ProductFeatureValue>>}
     */
    private function features(): array
    {
        $found = [];
        $ids = $this->Products()->column('ID');
        if ($ids !== []) {
            foreach (ProductFeatureValue::get()->filter('ProductID', $ids)->eagerLoad('Feature') as $value) {
                $found[(int) $value->ProductID][] = $value;
            }
        }
        $features = [];
        $values = [];
        foreach ($ids as $product) {
            foreach ($found[(int) $product] ?? [] as $value) {
                $feature = $value->Feature();
                if ($feature->exists()) {
                    $features[(int) $feature->ID] ??= $feature;
                    $values[(int) $feature->ID][(int) $product] ??= $value;
                }
            }
        }

        return [$features, $values];
    }

    /**
     * Title and Features (IDs, in the group's order) of each group; a feature can be in more than one. As the module
     * does on the product page: the group of the products' first feature first, or by name when the shop set that
     * (Feature.sort_features_by_group). What is in no group comes last.
     *
     * @param list<int> $features
     * @return array<int, array{Title: string, Features: list<int>}>
     */
    private function inGroups(array $features): array
    {
        if ($features === []) {
            return [];
        }
        $groups = [];
        $first = [];
        $others = $features;
        foreach (FeatureGroup::get()->filter('Features.ID', $features)->sort('Title') as $group) {
            $ids = [];
            foreach ($group->SortedFeatures()->filter('ID', $features) as $feature) {
                $ids[] = (int) $feature->ID;
            }
            $groups[(int) $group->ID] = ['Title' => (string) $group->Title, 'Features' => $ids];
            $first[(int) $group->ID] = min(array_keys(array_intersect($features, $ids)));
            $others = array_values(array_diff($others, $ids));
        }
        if (!Feature::config()->get('sort_features_by_group')) {
            uksort($groups, static fn (int $a, int $b): int => $first[$a] <=> $first[$b]);
        }
        if ($others !== []) {
            $groups[0] = ['Title' => _t('SilverShop\Storefront.OtherFeatures', 'Other'), 'Features' => $others];
        }

        return $groups;
    }

    /**
     * @param array<int, ProductFeatureValue> $values by product
     */
    private function row(Feature $feature, array $values): ArrayData
    {
        $cells = [];
        foreach ($this->Products() as $product) {
            $cells[] = self::cell($feature, $values[(int) $product->ID] ?? null);
        }
        $texts = array_map(static fn (array $cell): string => mb_strtolower(implode(':', $cell)), $cells);

        return ArrayData::create([
            'Title' => (string) $feature->Title,
            'IsSame' => count(array_unique($texts)) === 1,
            'Cells' => ArrayList::create(array_map(ArrayData::create(...), $cells)),
        ]);
    }

    /**
     * @return Cell
     */
    private static function cell(Feature $feature, ?ProductFeatureValue $value): array
    {
        $text = trim((string) $value?->Value);
        if ($text === '') {
            // Not filled in is something else than no.
            return ['Type' => 'none', 'Text' => ''];
        }
        if ($feature->ValueType === 'Boolean') {
            return ['Type' => $text === '0' ? 'no' : 'yes', 'Text' => ''];
        }
        if ($feature->ValueType === 'Number' && is_numeric($text)) {
            $format = new \NumberFormatter(i18n::get_locale(), \NumberFormatter::DECIMAL);
            $text = (string) $format->format((float) $text);
            if ((string) $feature->Unit !== '') {
                $text .= "\u{a0}" . $feature->Unit;
            }
        }

        return ['Type' => 'text', 'Text' => $text];
    }

    private function note(int $differences, int $total): string
    {
        return match (true) {
            $this->Count() < 2 => '',
            $differences === 0 => _t('SilverShop\Storefront.CompareGroupSame', 'no differences'),
            default => _t(
                'SilverShop\Storefront.CompareGroupDiffers',
                '{count} of {total} differ',
                ['count' => $differences, 'total' => $total]
            ),
        };
    }

    /**
     * @param array<ArrayData> $rows
     */
    private static function differences(array $rows): int
    {
        return count(array_filter($rows, static fn (ArrayData $row): bool => !$row->IsSame));
    }

    private function forgetOthers(string $chosen): void
    {
        if ($this->knownFor !== $chosen) {
            $this->knownFor = $chosen;
            $this->products = null;
            $this->groups = null;
        }
    }

    private function session(): ?Session
    {
        return Controller::curr()?->getRequest()->getSession();
    }
}
