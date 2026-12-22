<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * The day and place of a date (see CourseStub), and the seats it has left when it has seats of its own.
 */
class CourseDateStub extends Extension implements TestOnly
{
    /**
     * @var array<string, int> by SKU
     */
    public static array $seats = [];

    public function seatsLeft(): ?int
    {
        return self::$seats[(string) $this->getOwner()->InternalItemID] ?? null;
    }

    public function canPurchase(mixed $member = null, mixed $quantity = 1): ?bool
    {
        $left = $this->seatsLeft();

        return $left !== null && $left < max(1, (int) $quantity) ? false : null;
    }

    public function updateTitle(mixed &$title): void
    {
        $title ??= 'Day ' . $this->getOwner()->InternalItemID;
    }

    public function getFormatLabel(): string
    {
        return 'Delft';
    }
}
