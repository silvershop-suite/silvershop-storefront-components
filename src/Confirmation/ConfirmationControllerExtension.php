<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Confirmation;

use SilverShop\Extension\OrderManipulationExtension;
use SilverShop\Model\Order;
use SilverShop\Page\CheckoutPageController;
use SilverShop\StorefrontComponents\Checkout\CheckoutPart;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Middleware\HTTPCacheControlMiddleware;
use SilverStripe\Core\Extension;
use SilverStripe\View\Requirements;

/**
 * Gives the pages of silvershop-suite/order-confirmation (`checkout/complete` and `checkout/failed`) what the part's
 * templates show: {@see ConfirmationView} as `$SilverShopConfirmation`. That module decides who may see the order and
 * what happened to the payment.
 *
 * @extends Extension<CheckoutPageController&static>
 */
class ConfirmationControllerExtension extends Extension
{
    private const MODULE = 'silvershop-suite/storefront-components:';

    private const ACTIONS = ['complete', 'failed'];

    /**
     * The module's own answer with the view added. Done here and not in afterCallActionHandler: there the first
     * extension with an answer wins, and the BetterNavigator module always answers with the page as it was.
     *
     * @return array<string, mixed>|HTTPResponse|null
     */
    public function beforeCallActionHandler(HTTPRequest $request, string $action): array|HTTPResponse|null
    {
        $owner = $this->getOwner();
        if (!in_array($action, self::ACTIONS, true) || !ConfirmationPart::isEnabled()) {
            return null;
        }
        $result = $owner->$action($request);
        $order = is_array($result) ? $result['Order'] ?? null : null;
        if (!$order instanceof Order) {
            return $result;
        }

        $view = ConfirmationView::create(
            $order,
            (string) ($result['ConfirmationState'] ?? ''),
            $owner,
            (string) ($result['PaymentErrorMessage'] ?? '')
        );
        // One customer's order, and the payment may come through any moment.
        HTTPCacheControlMiddleware::singleton()->disableCache(true);
        if ($view->IsUnpaid()) {
            // Core only takes a new payment for an order it knows from this visitor's session; the visitor may have
            // come from a link in an email, on another device.
            OrderManipulationExtension::add_session_order($order);
        }
        $this->requirements($view);

        return array_merge($result, ['SilverShopConfirmation' => $view, 'Title' => $view->Title()]);
    }

    private function requirements(ConfirmationView $view): void
    {
        $config = ConfirmationPart::config();
        if ($config->get('css')) {
            Requirements::css(self::MODULE . 'parts/base/client/base.css');
            // The order lines, totals, review and payment methods look like the checkout the customer comes from.
            if (CheckoutPart::config()->get('css')) {
                Requirements::css(self::MODULE . 'parts/checkout/client/checkout.css');
            }
            Requirements::css(self::MODULE . 'parts/confirmation/client/confirmation.css');
        }
        if ($view->HasRetry() && $config->get('js') && CheckoutPart::config()->get('js')) {
            // Sends the form to pay again once, as in the checkout.
            Requirements::javascript(self::MODULE . 'parts/checkout/client/checkout.js', ['type' => 'module']);
        }
        if (!$view->IsPending()) {
            return;
        }
        $refresh = sprintf('<meta http-equiv="refresh" content="%d">', max(5, (int) $config->get('refresh')));
        if ($config->get('js')) {
            Requirements::javascript(
                self::MODULE . 'parts/confirmation/client/confirmation.js',
                ['type' => 'module']
            );
            $refresh = '<noscript>' . $refresh . '</noscript>';
        }
        Requirements::insertHeadTags($refresh, 'silvershop-confirmation-refresh');
    }
}
