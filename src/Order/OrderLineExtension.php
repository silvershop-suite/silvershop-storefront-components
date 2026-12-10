<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Order;

use SilverShop\Model\OrderItem;
use SilverShop\Page\CartPage;
use SilverShop\StorefrontComponents\Card\Measure;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Extension;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\SecurityToken;

/**
 * The quantity of a line as the cart, the checkout and the thank-you page show it.
 *
 * @extends Extension<OrderItem&static>
 */
class OrderLineExtension extends Extension
{
    /**
     * For a line sold by measure (silvershop-suite/decimal-quantity) in the notation of the prices beside it: "1,5".
     */
    public function SilverShopQuantity(): string
    {
        /** @var DataObject $line */
        $line = $this->getOwner();
        $isMeasured = $line->hasMethod('isDecimalLine') && $line->isDecimalLine();

        return $isMeasured ? Measure::number((float) $line->Quantity) : (string) $line->Quantity;
    }

    /**
     * Where such a line takes another amount, see CartPageControllerExtension::measure().
     */
    public function SilverShopMeasureLink(): string
    {
        $token = SecurityToken::inst();

        return Controller::join_links(
            CartPage::find_link(),
            'measure',
            (string) $this->getOwner()->ID,
            SecurityToken::is_enabled() ? '?' . http_build_query([$token->getName() => $token->getValue()]) : ''
        );
    }
}
