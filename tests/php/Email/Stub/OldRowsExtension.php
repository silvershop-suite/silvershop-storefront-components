<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\FieldType\DBField;

/**
 * Rows as they were before they had names: a Label and a Value with HTML, at the place where they are put.
 */
class OldRowsExtension extends Extension implements TestOnly
{
    public function updateRows(ArrayList $rows): void
    {
        $rows->unshift(ArrayData::create([
            'Label' => 'First',
            'Value' => DBField::create_field('HTMLFragment', '<em class="x">One</em> &amp; two<br>three'),
        ]));
        $rows->push(ArrayData::create(['Label' => 'Last', 'Value' => 'a < b']));
        $rows->find('Label', 'Contact')->Value = DBField::create_field('HTMLFragment', '<strong>Ada</strong>');
    }
}
