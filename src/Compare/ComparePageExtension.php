<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Compare;

use SilverShop\Comparison\Pagetypes\ProductComparisonPageController;
use SilverShop\Page\Product;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Middleware\HTTPCacheControlMiddleware;
use SilverStripe\Core\Extension;

/**
 * The page of silvershop/comparison with this part: `?products=29-38` compares those products (a link to share, and
 * without any to start again), and the script gets the page's pieces as JSON after each change.
 *
 * The script names the pieces it shows in the request header {@see self::HEADER}: `tray` and, on the page itself,
 * `page`.
 *
 * @extends Extension<ProductComparisonPageController&static>
 */
class ComparePageExtension extends Extension
{
    public const HEADER = 'X-Silvershop-Compare';

    private const TEMPLATES = [
        'tray' => 'SilverShop/Storefront/Compare/CompareTray',
        'page' => 'SilverShop/Storefront/Compare/ComparePageBody',
    ];

    protected function onAfterInit(): void
    {
        if (ComparePart::isEnabled()) {
            // What is on it is this visitor's.
            HTTPCacheControlMiddleware::singleton()->disableCache(true);
        }
    }

    protected function beforeCallActionHandler(HTTPRequest $request, string $action): ?HTTPResponse
    {
        $comparison = ComparePart::comparison();
        if (!$comparison) {
            return null;
        }
        if ($action === 'add') {
            // The module counts a product that is no longer there too, and then refuses the next one.
            $comparison->choose($comparison->chosen());
        }
        if ($action !== 'index') {
            return null;
        }
        $products = $request->getVar('products');
        if (is_string($products)) {
            $comparison->choose(explode('-', $products));
            if (!$this->isScript($request)) {
                return $this->getOwner()->redirect($comparison->Link());
            }
        }
        if (!$this->isScript($request)) {
            return null;
        }

        return $this->answer($comparison, $request, $products === ''
            ? _t('SilverShop\Storefront.CompareCleared', 'Comparison cleared')
            : '');
    }

    protected function afterCallActionHandler(HTTPRequest $request, string $action): ?HTTPResponse
    {
        $comparison = ComparePart::comparison();
        if (!$comparison || !in_array($action, ['add', 'remove'], true) || !$this->isScript($request)) {
            return null;
        }
        if ($action === 'remove') {
            return $this->answer(
                $comparison,
                $request,
                _t('SilverShop\Storefront.CompareRemoved', 'Removed from the comparison')
            );
        }
        if (in_array((int) $request->param('ID'), $comparison->chosen(), true)) {
            return $this->answer($comparison, $request, _t(
                'SilverShop\Storefront.CompareAdded',
                'Added to compare · {count}',
                ['count' => $comparison->CountLabel()]
            ));
        }

        $isThere = Product::get()->byID((int) $request->param('ID'))?->canView() ?? false;

        return $this->answer($comparison, $request, '', $isThere && $comparison->IsFull() ? 'full' : 'missing');
    }

    private function isScript(HTTPRequest $request): bool
    {
        return $request->getHeader(self::HEADER) !== null;
    }

    /**
     * @param string $refused why the product wasn't added: 'full', 'missing' (there is no such product) or ''
     */
    private function answer(
        Comparison $comparison,
        HTTPRequest $request,
        string $message,
        string $refused = ''
    ): HTTPResponse {
        $pieces = [];
        foreach (explode(',', (string) $request->getHeader(self::HEADER)) as $name) {
            $template = self::TEMPLATES[trim($name)] ?? null;
            if ($template) {
                $pieces[trim($name)] = (string) $this->getOwner()->renderWith(
                    $template,
                    ['IsRefused' => $refused === 'full']
                );
            }
        }
        $response = HTTPResponse::create((string) json_encode([
            'ids' => $comparison->IDs(),
            'message' => $message,
            'refused' => $refused,
            'pieces' => (object) $pieces,
        ]));
        $response->addHeader('Content-Type', 'application/json; charset=utf-8');

        return $response;
    }
}
