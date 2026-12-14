<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Search\Stub;

use SilverShop\Search\Facet\SearchFacet;
use SilverShop\Search\Query\SearchQuery;
use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataList;

/**
 * Stands in for a filter of another module (brands, colors): the maker, from the product's Model field. "Red" has a
 * colour, like a value of the colour filter.
 */
class MakerFacet implements SearchFacet, TestOnly
{
    public function getName(): string
    {
        return 'maker';
    }

    public function getTitle(): string
    {
        return 'Maker';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function apply(DataList $products, array $selected): DataList
    {
        return $selected === [] ? $products : $products->filter('Model', array_map('strval', $selected));
    }

    public function getOptions(DataList $context, SearchQuery $query): array
    {
        $selected = array_map('strval', $query->selected($this->getName()));
        $counts = [];
        foreach ($context->column('Model') as $model) {
            if ((string) $model !== '') {
                $counts[(string) $model] = ($counts[(string) $model] ?? 0) + 1;
            }
        }
        foreach ($selected as $value) {
            $counts[$value] ??= 0;
        }
        ksort($counts);
        $options = [];
        foreach ($counts as $model => $count) {
            $options[] = [
                'value' => (string) $model,
                'label' => (string) $model,
                'count' => $count,
                'active' => in_array((string) $model, $selected, true),
                'swatch' => $model === 'Red' ? '#c0392b' : null,
            ];
        }

        return $options;
    }
}
