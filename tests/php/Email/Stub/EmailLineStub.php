<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * What silvershop-suite/personalisation, silvershop-suite/product-bundles, silvershop-suite/decimal-quantity (its
 * unit) and silvershop-suite/food-information add to a line.
 */
class EmailLineStub extends Extension implements TestOnly
{
    private static array $db = [
        'StubEngraving' => 'Varchar',
        'StubContents' => 'Text',
    ];

    public function SubTitle(): string
    {
        return (string) $this->getOwner()->getField('StubContents');
    }

    public function PersonalisationSummary(): ArrayList
    {
        $text = (string) $this->getOwner()->getField('StubEngraving');

        return ArrayList::create($text === '' ? [] : [
            ArrayData::create(['Label' => 'Engraving', 'Value' => $text, 'Type' => 'Text']),
            ArrayData::create(['Label' => 'Letters', 'Value' => 'Italic', 'Type' => 'Select']),
        ]);
    }

    public function DecimalQuantityUnit(): string
    {
        return 'm';
    }

    public function FoodInformationLines(): ArrayList
    {
        return ArrayList::create([ArrayData::create(['Line' => 'Contains: milk'])]);
    }
}
