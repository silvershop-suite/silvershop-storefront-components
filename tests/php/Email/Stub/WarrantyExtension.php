<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email\Stub;

use SilverShop\Model\OrderItem;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * What a module or a site does to add, change, move and remove something, as in the README.
 */
class WarrantyExtension extends Extension implements TestOnly
{
    public function updateRows(ArrayList $rows): void
    {
        $rows->push(ArrayData::create([
            'Name' => 'warranty',
            'Label' => 'Warranty',
            'Lines' => ['Two years & a <day>', 'For the first owner'],
            'Link' => '/warranty?a=1&b=2',
            'LinkTitle' => 'What is covered',
            'Sort' => 15,
        ]));
        $rows->find('Name', 'contact')->Lines = ['Ada'];
        $rows->find('Name', 'billing-address')->Sort = 1;
        $rows->remove($rows->find('Name', 'notes'));
    }

    public function updateSteps(ArrayList $steps): void
    {
        $steps->push(ArrayData::create(['Name' => 'register', 'Text' => 'Register it for <free>.']));
    }

    public function updateLineDetails(array &$details, OrderItem $item): void
    {
        $details[] = 'Made in ' . $item->Product()->Title;
    }
}
