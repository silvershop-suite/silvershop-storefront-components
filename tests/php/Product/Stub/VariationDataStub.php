<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * Stands in on a variation for shippability and food-information: what is different for the variations with these SKUs.
 */
class VariationDataStub extends Extension implements TestOnly
{
    private static array $db = [
        'OwnFoodInformation' => 'Boolean',
    ];

    /**
     * @var list<string>
     */
    public static array $pickupOnly = [];

    public function IsPickupOnly(): bool
    {
        return in_array($this->getOwner()->InternalItemID, self::$pickupOnly, true);
    }

    public function getPickupOnlyReason(): string
    {
        return $this->IsPickupOnly() ? 'In-store pickup only — this item cannot be shipped.' : '';
    }

    public function FoodInformation(): string
    {
        return '<h2 id="food-information-title">Food</h2><p>In ' . $this->getOwner()->InternalItemID . '</p>';
    }
}
