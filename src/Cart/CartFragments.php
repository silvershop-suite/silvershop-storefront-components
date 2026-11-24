<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Cart;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Model\Order;
use SilverShop\ORM\OrderItemList;
use SilverShop\Page\CartPageController;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Middleware\HTTPCacheControlMiddleware;
use SilverStripe\Core\Injector\Injectable;

/**
 * The cart as JSON for the script: number of items and the freshly rendered parts the page asked for.
 *
 * The script names the parts it shows in the request header {@see self::HEADER}: `page` (cart page) and/or
 * `side` (side cart).
 */
class CartFragments
{
    use Injectable;

    public const HEADER = 'X-Silvershop-Cart';

    private const TEMPLATES = [
        'page' => 'SilverShop/Storefront/Cart/CartPageBody',
        'side' => 'SilverShop/Storefront/Cart/SideCart',
    ];

    public function isRequested(?HTTPRequest $request): bool
    {
        return $request !== null && CartPart::isEnabled() && $request->getHeader(self::HEADER) !== null;
    }

    /**
     * @param array<string, mixed> $extra
     */
    public function response(Controller $controller, HTTPRequest $request, array $extra = []): HTTPResponse
    {
        HTTPCacheControlMiddleware::singleton()->disableCache(true);

        $cart = ShoppingCart::singleton();
        $order = $this->filledCart();
        // Core calculates the totals once per request, before the change; the parts show them after it.
        $order?->calculate();
        $data = [
            'success' => $cart->getMessageType() !== 'bad',
            'message' => (string) $cart->getMessage(),
            'messageType' => $cart->getMessageType(),
            'count' => $this->count($order),
            'countLabel' => $this->countLabel($order),
        ];

        // The message goes to the script, which shows or announces it; don't also render it into the parts.
        $cart->clearMessage();

        $data['fragments'] = (object) $this->render($controller, $request);

        $response = HTTPResponse::create((string) json_encode(array_merge($data, $extra)));
        $response->addHeader('Content-Type', 'application/json; charset=utf-8');

        return $response;
    }

    public function count(?Order $order): float
    {
        $items = $order?->Items();

        return $items instanceof OrderItemList ? round($items->Quantity(), 3) : 0.0;
    }

    public function countLabel(?Order $order): string
    {
        $count = $this->count($order);

        return $count === 1.0
            ? _t('SilverShop\Storefront.CartItemsSingular', '1 item')
            : _t('SilverShop\Storefront.CartItemsPlural', '{count} items', ['count' => $count]);
    }

    /**
     * @return array<string, string>
     */
    private function render(Controller $controller, HTTPRequest $request): array
    {
        $fragments = [];
        foreach (explode(',', (string) $request->getHeader(self::HEADER)) as $name) {
            $name = trim($name);
            // The cart page's own parts (the cart form) need its controller.
            if ($name === 'page' && !$controller instanceof CartPageController) {
                continue;
            }
            if (isset(self::TEMPLATES[$name])) {
                $fragments[$name] = (string) $controller->renderWith(self::TEMPLATES[$name]);
            }
        }

        return $fragments;
    }

    private function filledCart(): ?Order
    {
        $order = ShoppingCart::curr();

        return $order instanceof Order && $order->Items()->exists() ? $order : null;
    }
}
