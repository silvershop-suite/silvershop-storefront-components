<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Cart;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Model\Order;
use SilverShop\Page\CartPageController;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Middleware\HTTPCacheControlMiddleware;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Security\SecurityToken;

/**
 * The cart as JSON for the script: number of items and the freshly rendered parts the page asked for.
 *
 * The script names the parts it shows in the request header {@see self::HEADER}: `page` (cart page) and/or
 * `side` (side cart), or `token` when the page it runs on was cached with another visitor's security token.
 */
class CartFragments
{
    use Injectable;

    public const HEADER = 'X-Silvershop-Cart';

    private const TOKEN = 'token';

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
        if (in_array(self::TOKEN, $this->names($request), true)) {
            $token = SecurityToken::inst();
            $data['token'] = ['name' => $token->getName(), 'value' => $token->getValue()];
        }

        $response = HTTPResponse::create((string) json_encode(array_merge($data, $extra)));
        $response->addHeader('Content-Type', 'application/json; charset=utf-8');

        return $response;
    }

    /**
     * The number of items; a line sold by measure (1.25 kg) is one item.
     */
    public function count(?Order $order): int
    {
        $count = 0;
        foreach ($order?->Items() ?? [] as $item) {
            $measured = $item->hasMethod('isDecimalLine') && $item->isDecimalLine();
            $count += $measured ? 1 : (int) $item->Quantity;
        }

        return $count;
    }

    public function countLabel(?Order $order): string
    {
        $count = $this->count($order);

        return $count === 1
            ? _t('SilverShop\Storefront.CartItemsSingular', '1 item')
            : _t('SilverShop\Storefront.CartItemsPlural', '{count} items', ['count' => $count]);
    }

    /**
     * @return array<string, string>
     */
    private function render(Controller $controller, HTTPRequest $request): array
    {
        $fragments = [];
        foreach ($this->names($request) as $name) {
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

    /**
     * What the script asked for.
     *
     * @return array<int, string>
     */
    private function names(HTTPRequest $request): array
    {
        return array_map('trim', explode(',', (string) $request->getHeader(self::HEADER)));
    }

    private function filledCart(): ?Order
    {
        $order = ShoppingCart::curr();

        return $order instanceof Order && $order->Items()->exists() ? $order : null;
    }
}
