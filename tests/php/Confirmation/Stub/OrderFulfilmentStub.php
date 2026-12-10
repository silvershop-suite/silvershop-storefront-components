<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Confirmation\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * What silvershop-suite/delivery-scheduling and silvershop-suite/click-and-collect add to an order: the chosen moment
 * (or "asap") and whether the order is picked up.
 */
class OrderFulfilmentStub extends Extension implements TestOnly
{
    private static array $db = [
        'StubMoment' => 'Varchar',
        'StubPickup' => 'Boolean',
        'StubReady' => 'Boolean',
    ];

    public function SelectedWindowSummary(): string
    {
        return $this->IsAsapDelivery() ? 'As soon as possible' : (string) $this->getOwner()->getField('StubMoment');
    }

    public function IsAsapDelivery(): bool
    {
        return $this->getOwner()->getField('StubMoment') === 'asap';
    }

    public function IsPickup(): bool
    {
        return (bool) $this->getOwner()->getField('StubPickup');
    }

    public function IsReadyForPickup(): bool
    {
        return (bool) $this->getOwner()->getField('StubReady');
    }

    public function PickupLocationSummary(): string
    {
        return '<strong>The shop</strong><br>Kerkstraat 1';
    }
}
