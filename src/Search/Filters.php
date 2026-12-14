<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Search;

use SilverStripe\Control\HTTPRequest;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * The filters of a list of products as the templates show them: one form with a group of checkboxes per filter, and the
 * active filters as links that each remove one value.
 *
 * Built from the rows of silvershop-suite/search (`FacetView`: Name, Title and Options with Value, Label, Count,
 * Active, Swatch and Link), so every filter the module has shows, also those of other modules, and none that it
 * doesn't have.
 */
final class Filters
{
    /**
     * What the filters show, or null when there is nothing to filter and nothing filtered.
     *
     * - Facets: per filter Name, Title, Id, Options (Value, Label, Count, Active, Swatch, Id, InputName), Shown and
     *   More (the options before and after "Show more"), MoreOpen, HasActive
     * - Active: per chosen value Facet, Label, Name (both), Swatch and Link (the same list without it), ActiveCount
     *   and HasActive
     * - Action and Fields: the address of the form and what it carries along (search words, order, hidden filters)
     * - ClearLink: the same list without any filter
     *
     * @param iterable<mixed>|null $rows the module's filter rows
     * @param string $link the list's own address
     * @param array<int, string> $hide filters not to show (their chosen values stay)
     * @param string|null $sort the list's order as it is shown, by its name in the address ('' is the shop's own);
     *                          null keeps the address's
     */
    public static function describe(
        ?iterable $rows,
        HTTPRequest $request,
        string $link,
        array $hide = [],
        ?string $sort = null
    ): ?ArrayData {
        $names = FilterRequest::facetNames($request);
        $vars = self::vars($request, $sort);
        $visible = max(0, (int) SearchPart::config()->get('visible_options'));
        $facets = ArrayList::create();
        $active = ArrayList::create();
        $shown = [];

        foreach ($rows ?? [] as $row) {
            if (!is_object($row) || !isset($row->Options)) {
                continue;
            }
            $name = (string) $row->Name;
            $isHidden = in_array($name, $hide, true);
            $options = [];
            foreach ($row->Options as $option) {
                $value = (string) $option->Value;
                $data = [
                    'Value' => $value,
                    'Label' => (string) $option->Label,
                    'Count' => (int) $option->Count,
                    'Active' => (bool) $option->Active,
                    'Swatch' => (string) ($option->Swatch ?? ''),
                    'Id' => 'silvershop-filter-' . self::slug($name) . '-' . self::slug($value),
                    'InputName' => $name . '[]',
                ];
                $options[] = ArrayData::create($data);
                if ($data['Active']) {
                    $active->push(ArrayData::create([
                        'Facet' => (string) $row->Title,
                        'Label' => $data['Label'],
                        'Name' => (string) $row->Title . ': ' . $data['Label'],
                        'Swatch' => $data['Swatch'],
                        'Link' => (string) $option->Link,
                    ]));
                }
            }
            if ($isHidden || $options === []) {
                continue;
            }
            $shown[] = $name;
            $first = $visible > 0 && count($options) > $visible + 1 ? array_slice($options, 0, $visible) : $options;
            $more = array_slice($options, count($first));
            $facets->push(ArrayData::create([
                'Name' => $name,
                'Title' => (string) $row->Title,
                'Id' => 'silvershop-filter-' . self::slug($name),
                'Options' => ArrayList::create($options),
                'Shown' => ArrayList::create($first),
                'More' => ArrayList::create($more),
                'MoreOpen' => array_filter($more, static fn (ArrayData $option): bool => (bool) $option->Active) !== [],
                'HasActive' => array_filter($options, static fn (ArrayData $option): bool => (bool) $option->Active)
                    !== [],
                'IsSwatch' => array_filter($options, static fn (ArrayData $option): bool => $option->Swatch !== '')
                    !== [],
            ]));
        }

        if (!$facets->exists() && !$active->exists()) {
            return null;
        }

        return ArrayData::create([
            'Facets' => $facets,
            'Active' => $active,
            'ActiveCount' => $active->count(),
            'HasActive' => $active->exists(),
            'Action' => $link,
            'Fields' => self::fields(array_diff_key($vars, array_flip($shown))),
            'ClearLink' => self::link($link, array_diff_key($vars, array_flip($names))),
        ]);
    }

    /**
     * The parameters in the address that a filter form keeps: not the page number (a new filter starts at page 1) or
     * what Silverstripe adds itself, and the order as the list shows it.
     *
     * @return array<string, mixed>
     */
    private static function vars(HTTPRequest $request, ?string $sort): array
    {
        $vars = $request->getVars();
        unset($vars['url'], $vars['flush'], $vars['start']);
        if ($sort !== null) {
            // An order the list doesn't know isn't carried along.
            unset($vars['sort']);
            if ($sort !== '') {
                $vars['sort'] = $sort;
            }
        }
        foreach (array_keys($vars) as $name) {
            if (str_starts_with((string) $name, 'action_')) {
                unset($vars[$name]);
            }
        }

        return $vars;
    }

    /**
     * Parameters as hidden fields, also when one is a list.
     *
     * @param array<string, mixed> $vars
     * @return ArrayList<ArrayData>
     */
    private static function fields(array $vars): ArrayList
    {
        $fields = ArrayList::create();
        foreach ($vars === [] ? [] : explode('&', http_build_query($vars)) as $pair) {
            [$name, $value] = explode('=', $pair, 2) + [1 => ''];
            $fields->push(ArrayData::create(['Name' => urldecode($name), 'Value' => urldecode($value)]));
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $vars
     */
    private static function link(string $link, array $vars): string
    {
        return $link . ($vars === [] ? '' : '?' . http_build_query($vars));
    }

    /**
     * A value as part of an id: the same value gives the same id on the next page, so the focus can stay on it.
     */
    private static function slug(string $value): string
    {
        $slug = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $value), '-');

        return $slug === $value && $slug !== '' ? $slug : $slug . '-' . hash('crc32b', $value);
    }
}
