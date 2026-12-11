<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email\Stub;

use SilverShop\Model\Order;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * What silvershop-suite/order-confirmation says about the confirmation email since 1.3.
 *
 * @extends Extension<Order>
 */
class ConfirmationModuleStub extends Extension implements TestOnly
{
    public static string $state = 'none';

    public static bool $isOn = true;

    public static string $text = '';

    public function ConfirmationEmailState(): string
    {
        return self::$state;
    }

    public function HasConfirmationEmail(): bool
    {
        return self::$isOn;
    }

    public function PaymentText(): string
    {
        return self::$text;
    }
}
