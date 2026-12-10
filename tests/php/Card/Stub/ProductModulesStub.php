<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Card\Stub;

use SilverShop\Forms\VariationForm;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * Stands in for modules that change how a product is sold, by its SKU: a form of its own (bundles, personalisation),
 * sold by measure (decimal-quantity), not for sale now (timed-availability).
 */
class ProductModulesStub extends Extension implements TestOnly
{
    public function updateFormClass(string &$formClass): void
    {
        if ($this->getOwner()->InternalItemID === 'own-form') {
            $formClass = VariationForm::class;
        }
    }

    public function IsDecimalQuantity(): bool
    {
        return $this->getOwner()->InternalItemID === 'by-measure';
    }

    public function canPurchase(mixed $member = null, int $quantity = 1): bool
    {
        return $this->getOwner()->InternalItemID !== 'out-of-season';
    }
}
