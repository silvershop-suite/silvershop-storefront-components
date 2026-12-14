<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Account;

use SilverShop\Model\Order;
use SilverShop\Page\CheckoutPageController;
use SilverShop\StorefrontComponents\Order\OrderPageView;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Middleware\HTTPCacheControlMiddleware;
use SilverStripe\Core\Extension;

/**
 * Core's page of one order for a guest (`checkout/order/ID`, where core sends a guest after paying when
 * silvershop-suite/order-confirmation isn't there): the same order page as in the account. Core decides who may see the
 * order: only the browser that placed it.
 *
 * @extends Extension<CheckoutPageController&static>
 */
class GuestOrderExtension extends Extension
{
    /**
     * @return array<string, mixed>|HTTPResponse|null
     */
    public function beforeCallActionHandler(HTTPRequest $request, string $action): array|HTTPResponse|null
    {
        if ($action !== 'order' || !AccountPart::isEnabled()) {
            return null;
        }
        $owner = $this->getOwner();
        $result = $owner->order($request);
        $order = is_array($result) ? $result['Order'] ?? null : null;
        if (!$order instanceof Order) {
            return $result;
        }
        $view = OrderPageView::create($order, $owner);
        HTTPCacheControlMiddleware::singleton()->disableCache(true);
        AccountControllerExtension::requirements();

        return array_merge($result, ['SilverShopOrder' => $view, 'Title' => $view->Title()]);
    }
}
