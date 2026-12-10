<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email;

use SilverShop\Model\Order;
use SilverStripe\Core\Extension;

/**
 * `$Order.SilverShopEmail` in the email templates of this part, and `$Order.SilverShopEmail.PlainText`.
 *
 * @extends Extension<Order&static>
 */
class OrderEmailExtension extends Extension
{
    public function SilverShopEmail(): OrderEmail
    {
        return OrderEmail::create($this->getOwner());
    }
}
