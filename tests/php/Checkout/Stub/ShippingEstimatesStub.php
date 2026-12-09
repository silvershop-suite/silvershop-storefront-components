<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Checkout\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\List\ArrayList;

/**
 * Order::getShippingEstimates() as silvershop/shipping adds it: a pickup for free and delivery for a price.
 */
class ShippingEstimatesStub extends Extension implements TestOnly
{
    public function getShippingEstimates(): ArrayList
    {
        $pickup = ShippingMethodStub::create(['ID' => 1, 'Name' => 'Collect in store']);
        $post = ShippingMethodStub::create(['ID' => 2, 'Name' => 'Post', 'Description' => '1 to 2 working days']);

        return ArrayList::create([$pickup->setEstimate(0), $post->setEstimate(4.95)]);
    }
}
