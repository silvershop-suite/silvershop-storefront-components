<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverShop\Model\Variation\Variation;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataList;

/**
 * Stands in for silvershop-suite/courses: a product with SKU "course" has dates, variations called after their SKU. One
 * that starts with "past" has been.
 */
class CourseStub extends Extension implements TestOnly
{
    public function hasBookableSessions(): bool
    {
        return $this->getOwner()->InternalItemID === 'course';
    }

    public function UpcomingSessions(): DataList
    {
        return Variation::get()
            ->filter(['ProductID' => $this->getOwner()->ID, 'InternalItemID:StartsWith:not' => 'past'])
            ->sort('InternalItemID');
    }

    public function updateFormClass(string &$formClass): void
    {
        if ($this->hasBookableSessions()) {
            $formClass = CourseFormStub::class;
        }
    }
}
