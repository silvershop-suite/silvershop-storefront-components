<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * What silvershop-suite/downloads, silvershop-suite/withdrawal and silvershop-suite/store-locations add to an order.
 */
class EmailOrderStub extends Extension implements TestOnly
{
    private static array $db = [
        'StubDownload' => 'Varchar',
        'StubWithdrawal' => 'Varchar',
    ];

    public function DownloadLinksForOrder(): ArrayList
    {
        $title = (string) $this->getOwner()->getField('StubDownload');

        return ArrayList::create($title === '' ? [] : [
            ArrayData::create(['Title' => $title, 'Link' => '/download/7?t=x&o=1']),
        ]);
    }

    public function WithdrawalInfo(): ?ArrayData
    {
        $state = (string) $this->getOwner()->getField('StubWithdrawal');

        return $state === '' ? null : ArrayData::create([
            'Name' => 'withdrawal',
            'State' => $state,
            'Label' => 'Withdraw from my purchase',
            'Lines' => ArrayList::create([
                ArrayData::create(['Text' => 'You can withdraw until 14 days after you receive the order.']),
                ArrayData::create(['Text' => 'Board <1> can\'t be withdrawn: Made with your own text']),
            ]),
            'Link' => $state === 'open' ? 'http://localhost/withdraw/1?t=x' : '',
            'LinkTitle' => 'Withdraw from my purchase',
        ]);
    }

    public function PickupStoreLocation(): ArrayData
    {
        return new class () extends ArrayData {
            public function DirectionsLink(): string
            {
                return 'https://maps.example.com/?to=Kerkstraat%201&mode=walk';
            }
        };
    }
}
