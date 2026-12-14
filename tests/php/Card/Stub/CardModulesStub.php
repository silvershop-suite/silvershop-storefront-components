<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Card\Stub;

use SilverShop\Model\Variation\AttributeValue;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\ORM\DataList;

/**
 * Stands in on a product for silvershop-suite/brands, reviews and colors with their own relations: a brand, reviews
 * with the average kept on the product for sorting, and the colours it is made of. Also product-status and
 * shippability, which only read fields.
 */
class CardModulesStub extends Extension implements TestOnly
{
    public static bool $reviewsEnabled = true;

    private static array $db = [
        'AverageRating' => 'Decimal(4,3)',
        'MadeToOrder' => 'Boolean',
        'PickupOnly' => 'Boolean',
    ];

    private static array $has_one = [
        'Brand' => CardBrandStub::class,
    ];

    private static array $has_many = [
        'Reviews' => CardReviewStub::class . '.Subject',
    ];

    private static array $many_many = [
        'Colours' => AttributeValue::class,
    ];

    public function ReviewsEnabled(): bool
    {
        return self::$reviewsEnabled;
    }

    public function ApprovedReviews(): DataList
    {
        $owner = $this->getOwner();

        return $owner->isInDB() ? $owner->Reviews()->filter('Approved', true) : CardReviewStub::get()->filter('ID', 0);
    }

    public function RatingCount(): int
    {
        return $this->ApprovedReviews()->count();
    }

    public function AverageRating(): float
    {
        return round((float) $this->ApprovedReviews()->avg('Rating'), 1);
    }

    /**
     * Keeps the average on the product, as the module does when a review is approved.
     */
    public function recalculateAverageRating(): void
    {
        $owner = $this->getOwner();
        $owner->AverageRating = round((float) $owner->Reviews()->filter('Approved', true)->avg('Rating'), 3);
        $owner->write();
    }

    public function getProductStatusBadge(): ?ArrayData
    {
        return $this->getOwner()->MadeToOrder
            ? ArrayData::create(['Label' => 'Made to order', 'LeadTime' => '', 'ExpectedDate' => null])
            : null;
    }

    public function IsPickupOnly(): bool
    {
        return (bool) $this->getOwner()->PickupOnly;
    }

    public function getPickupOnlyReason(): string
    {
        return $this->IsPickupOnly() ? 'too big to send' : '';
    }
}
