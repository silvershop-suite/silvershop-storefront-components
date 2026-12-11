<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email;

use SilverShop\Model\Order;
use SilverStripe\Core\Extension;
use SilverStripe\View\SSViewer;

/**
 * `$Order.SilverShopEmail` in the email templates of this part, and `$Order.SilverShopEmail.PlainText`. The same for
 * `$Order.SilverShopPaymentEmail`, the short one when the money arrives later.
 *
 * @extends Extension<Order&static>
 */
class OrderEmailExtension extends Extension
{
    public function SilverShopEmail(): OrderEmail
    {
        return OrderEmail::create($this->getOwner());
    }

    public function SilverShopPaymentEmail(): OrderEmail
    {
        return OrderEmail::create($this->getOwner())->forPayment();
    }

    /**
     * silvershop-suite/delivery-scheduling asks this before it emails the chosen time itself. This email shows it, and
     * silvershop-suite/order-confirmation sends one to every customer whose order is certain, when that is on.
     */
    public function updateConfirmationShowsSchedule(bool &$isShown): void
    {
        /** @var Order $order */
        $order = $this->getOwner();
        // Not only the current themes: somebody in the CMS can be the cause of the email.
        $themes = [...SSViewer::get_themes(), ...(array) SSViewer::config()->uninherited('themes')];
        if (
            in_array(EmailPart::THEME, $themes, true)
            && $order->hasMethod('HasConfirmationEmail')
            && $order->HasConfirmationEmail()
        ) {
            $isShown = true;
        }
    }
}
