<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Category;

use SilverStripe\Control\Controller;
use SilverStripe\Core\Convert;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\PaginatedList;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;

/**
 * The links of a list of products on one page: page numbers, the fields that the sort form carries along and the
 * address of the first page. Shared by the category page and the search page: every parameter in the address stays
 * (search words, filters), except the page number when the order changes.
 */
final class ListingLinks
{
    /**
     * @param string $link the page's own address
     * @param array<string, mixed> $vars the parameters in the address
     * @param string $sort the order now, by its name in the address; '' is the shop's own
     */
    public function __construct(
        private readonly string $link,
        private readonly PaginatedList $list,
        private readonly array $vars,
        private readonly string $sort = '',
    ) {
    }

    /**
     * "7 products", or "7 results for “mug”", with the number in bold.
     */
    public static function countLabel(int $total, string $query = ''): DBHTMLText
    {
        $text = $query === ''
            ? _t('SilverShop\\Storefront.ProductCount', '{count} product|{count} products', ['count' => $total])
            : _t('SilverShop\\Storefront.SearchCount', '{count} result for “{query}”|{count} results for “{query}”', [
                'count' => $total,
                'query' => $query,
            ]);
        $html = preg_replace("/(?<!\d){$total}(?!\d)/", '<strong>$0</strong>', Convert::raw2xml($text), 1);
        /** @var DBHTMLText $label */
        $label = DBField::create_field('HTMLFragment', (string) $html);

        return $label;
    }

    /**
     * The parameters that stay when the page or the order changes: not the page number itself, so a new order starts at
     * page 1, and not what Silverstripe adds itself.
     *
     * @return array<string, mixed>
     */
    public function query(): array
    {
        $query = $this->vars;
        unset($query['url'], $query['flush'], $query[$this->list->getPaginationGetVar()], $query['sort']);
        foreach (array_keys($query) as $name) {
            if (str_starts_with((string) $name, 'action_')) {
                unset($query[$name]);
            }
        }

        return $this->sort === '' ? $query : $query + ['sort' => $this->sort];
    }

    /**
     * The same parameters as fields for the sort form (without the order itself), also when one is a list (`brand[]`).
     *
     * @return ArrayList<ArrayData>
     */
    public function sortFields(): ArrayList
    {
        $fields = ArrayList::create();
        $query = array_diff_key($this->query(), ['sort' => true]);
        foreach ($query === [] ? [] : explode('&', http_build_query($query)) as $pair) {
            [$name, $value] = explode('=', $pair, 2) + [1 => ''];
            $fields->push(ArrayData::create(['Name' => urldecode($name), 'Value' => urldecode($value)]));
        }

        return $fields;
    }

    /**
     * The first, the current and the last page with their neighbours; a null Link is a gap.
     *
     * @return ArrayList<ArrayData>
     */
    public function pages(): ArrayList
    {
        $current = (int) $this->list->CurrentPage();
        $last = (int) $this->list->TotalPages();
        $pages = ArrayList::create();
        $previous = 0;
        foreach ($last > 1 ? range(1, $last) : [] as $number) {
            // A gap of one page is that page.
            $isShown = in_array($number, [1, $last], true) || abs($number - $current) <= 1
                || ($number === 2 && $current === 4) || ($number === $last - 1 && $current === $last - 3);
            if (!$isShown) {
                continue;
            }
            if ($number > $previous + 1) {
                $pages->push(ArrayData::create(['Number' => 0, 'Link' => null, 'IsCurrent' => false]));
            }
            $pages->push(ArrayData::create([
                'Number' => $number,
                'Link' => $this->pageLink($number),
                'IsCurrent' => $number === $current,
            ]));
            $previous = $number;
        }

        return $pages;
    }

    public function previousLink(): string
    {
        $current = (int) $this->list->CurrentPage();

        return $current > 1 ? $this->pageLink($current - 1) : '';
    }

    public function nextLink(): string
    {
        $current = (int) $this->list->CurrentPage();

        return $current < (int) $this->list->TotalPages() ? $this->pageLink($current + 1) : '';
    }

    public function firstPageLink(): string
    {
        return $this->link($this->query());
    }

    private function pageLink(int $number): string
    {
        $query = $this->query();
        if ($number > 1) {
            $query[$this->list->getPaginationGetVar()] = ($number - 1) * $this->list->getPageLength();
        }

        return $this->link($query);
    }

    /**
     * The page's own address with these parameters.
     *
     * @param array<string, mixed> $query
     */
    public function link(array $query): string
    {
        return Controller::join_links($this->link, $query === [] ? null : '?' . http_build_query($query));
    }
}
