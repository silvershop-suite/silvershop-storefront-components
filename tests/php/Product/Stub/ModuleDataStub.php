<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\FieldType\DBField;

/**
 * Stands in on a product for the modules that only give data: brands, reviews, product-status, shippability, downloads,
 * colors, usp, food-information and related-products, with the names those modules use. Each has nothing to say until a
 * test fills it in.
 */
class ModuleDataStub extends Extension implements TestOnly
{
    /**
     * @var array<string, mixed> what a method answers, by its name
     */
    public static array $data = [];

    public function Brand(): ?ArrayData
    {
        return self::$data['Brand'] ?? null;
    }

    public function ReviewsEnabled(): bool
    {
        return self::$data['ReviewsEnabled'] ?? true;
    }

    public function QnaEnabled(): bool
    {
        return self::$data['QnaEnabled'] ?? false;
    }

    /**
     * The second product for search engines that the reviews module has.
     */
    public function ReviewsSchemaOrg(): mixed
    {
        return DBField::create_field('HTMLFragment', '<script type="application/ld+json">{"@type":"Product"}</script>');
    }

    public function RatingCount(): int
    {
        return self::$data['RatingCount'] ?? 0;
    }

    public function AverageRating(): float
    {
        return self::$data['AverageRating'] ?? 0.0;
    }

    public function getProductStatusBadge(): ?ArrayData
    {
        return self::$data['ProductStatusBadge'] ?? null;
    }

    public function IsPickupOnly(): bool
    {
        return isset(self::$data['PickupOnlyReason']);
    }

    public function getPickupOnlyReason(): string
    {
        return self::$data['PickupOnlyReason'] ?? '';
    }

    public function isDigital(): bool
    {
        return self::$data['isDigital'] ?? false;
    }

    public function Colours(): ArrayList|DataList
    {
        return self::$data['Colours'] ?? ArrayList::create();
    }

    public function USPs(string $place): ArrayList
    {
        return ArrayList::create(array_map(
            static fn (array $point): ArrayData => ArrayData::create($point),
            $place === 'pdp' ? self::$data['USPs'] ?? [] : []
        ));
    }

    public function HasFoodInformation(): bool
    {
        return isset(self::$data['FoodInformation']);
    }

    public function FoodInformation(): mixed
    {
        return DBField::create_field('HTMLFragment', self::$data['FoodInformation'] ?? '');
    }

    public function UpSells(): ArrayList|DataList
    {
        return self::$data['UpSells'] ?? ArrayList::create();
    }

    public function RelatedItems(): ArrayList|DataList
    {
        return self::$data['RelatedItems'] ?? ArrayList::create();
    }
}
