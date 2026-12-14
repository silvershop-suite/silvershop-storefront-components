<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Account\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * What silvershop-suite/shipping-labels (track and trace), invoicing (invoices) and withdrawal (the button) give an
 * order, switched on per order by a field.
 */
class OrderBlocksStub extends Extension implements TestOnly
{
    private static array $db = [
        'StubTracking' => 'Varchar',
        'StubInvoice' => 'Varchar',
        'StubWithdrawal' => 'Varchar',
    ];

    public function getTrackingNumber(): string
    {
        return (string) $this->getOwner()->getField('StubTracking');
    }

    public function getTrackingUrl(): string
    {
        $code = $this->getTrackingNumber();

        return $code === '' ? '' : 'https://track.example.com/' . $code;
    }

    public function CustomerInvoices(): ArrayList
    {
        $number = (string) $this->getOwner()->getField('StubInvoice');
        $token = (string) $this->getOwner()->getField('GuestToken');

        return ArrayList::create($number === '' ? [] : [ArrayData::create([
            'Number' => $number,
            'DocumentURL' => '/invoicing/invoice/7',
            'PdfLink' => '/invoicing/invoice/7/pdf' . ($token === '' ? '' : '?t=' . $token),
        ])]);
    }

    public function WithdrawalInfo(): ?ArrayData
    {
        $state = (string) $this->getOwner()->getField('StubWithdrawal');
        if ($state === '') {
            return null;
        }

        return ArrayData::create([
            'State' => $state,
            'CanWithdraw' => $state === 'open',
            'Lines' => ArrayList::create([ArrayData::create(['Text' => $state === 'open'
                ? 'You can withdraw until the end of 24 December 2026.'
                : 'Withdrawn on 12 December 2026.'])]),
            'Link' => $state === 'open' ? '/withdraw/' . (int) $this->getOwner()->ID : '',
            'LinkTitle' => 'Withdraw from my purchase',
        ]);
    }

    public function HasConfirmedWithdrawal(): bool
    {
        return $this->getOwner()->getField('StubWithdrawal') === 'withdrawn';
    }
}
