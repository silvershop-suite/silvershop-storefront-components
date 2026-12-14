<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Search;

use SilverStripe\Control\HTTPRequest;
use SilverStripe\Core\Resettable;

/**
 * The filters in the address of a request.
 *
 * silvershop-suite/search reads one comma list per filter (`?brand=5,8`). A form without a script can't send that: its
 * checkboxes send `brand[]=5&brand[]=8`. {@see self::normalise()} turns such a list into the module's form before the
 * module reads it, so the filter form works without a script and the module stays as it is.
 */
final class FilterRequest implements Resettable
{
    /**
     * The names of the filters, per request: asking the module builds every filter (with a query for the attributes).
     *
     * @var \WeakMap<HTTPRequest, array<int, string>>|null
     */
    private static ?\WeakMap $names = null;

    /**
     * The names of the filters the search module has now (its own and those of other modules), in its order.
     *
     * @return array<int, string>
     */
    public static function facetNames(HTTPRequest $request): array
    {
        if (!SearchPart::isInstalled()) {
            return [];
        }
        self::$names ??= new \WeakMap();
        if (!isset(self::$names[$request])) {
            $registry = SearchPart::REGISTRY;
            self::$names[$request] = array_values(array_map('strval', (new $registry())->names()));
        }

        return self::$names[$request];
    }

    /**
     * Filters sent as a list (`brand[]=5&brand[]=8`) as the module's comma list (`brand=5,8`).
     */
    public static function normalise(HTTPRequest $request): void
    {
        $lists = array_filter($request->getVars(), 'is_array');
        if ($lists === []) {
            return;
        }
        foreach (array_intersect(array_keys($lists), self::facetNames($request)) as $name) {
            $values = [];
            array_walk_recursive($lists[$name], static function (mixed $value) use (&$values): void {
                $value = trim((string) $value);
                if ($value !== '') {
                    $values[] = $value;
                }
            });
            if ($values === []) {
                $request->offsetUnset($name);
            } else {
                $request->offsetSet($name, implode(',', array_values(array_unique($values))));
            }
        }
    }

    /**
     * Forget the names (between tests, and on flush).
     */
    public static function reset(): void
    {
        self::$names = null;
    }
}
