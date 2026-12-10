<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;

/**
 * The day and place of a date (see CourseStub).
 */
class CourseDateStub extends Extension implements TestOnly
{
    public function updateTitle(mixed &$title): void
    {
        $title ??= 'Day ' . $this->getOwner()->InternalItemID;
    }

    public function getFormatLabel(): string
    {
        return 'Delft';
    }
}
