<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Card\Stub;

use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataObject;

/**
 * Stands in for a review of silvershop-suite/reviews: of any kind of page, approved or not.
 *
 * @property int $Rating
 * @property bool $Approved
 */
class CardReviewStub extends DataObject implements TestOnly
{
    private static string $table_name = 'StorefrontTest_CardReview';

    private static array $db = [
        'Rating' => 'Int',
        'Approved' => 'Boolean',
    ];

    private static array $has_one = [
        'Subject' => DataObject::class,
    ];
}
