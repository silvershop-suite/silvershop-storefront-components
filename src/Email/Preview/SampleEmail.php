<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email\Preview;

use SilverShop\StorefrontComponents\Card\Measure;
use SilverShop\StorefrontComponents\Email\OrderEmail;
use SilverShop\StorefrontComponents\Order\OrderDetails;
use SilverShop\StorefrontComponents\Order\OrderLineText;
use SilverShop\StorefrontComponents\Order\OrderPayment;
use SilverShop\StorefrontComponents\Order\OrderRow;
use SilverStripe\Control\Director;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ModelData;

/**
 * The email of a {@see SampleOrder}. The words, rows and templates are the real ones, only the data is made up.
 */
class SampleEmail extends OrderEmail
{
    public function __construct(private readonly SampleOrder $sample)
    {
        parent::__construct($sample->order());
        if ($sample->is('payment')) {
            $this->forPayment();
        }
    }

    public function forTemplate(): string
    {
        return $this->withSample(fn (): string => parent::forTemplate());
    }

    public function PlainText(): string
    {
        return $this->withSample(fn (): string => parent::PlainText());
    }

    public function IsPending(): bool
    {
        return false;
    }

    public function CountLabel(): string
    {
        $count = 0;
        foreach ($this->sample->lines() as $line) {
            $count += is_float($line['quantity']) ? 1 : $line['quantity'];
        }

        return _t('SilverShop\\Storefront.CartItemsPlural', '{count} items', ['count' => $count]);
    }

    public function OrderLink(): string
    {
        return $this->sample->is('bare') ? '' : Director::absoluteURL('checkout/complete/1048?t=sample');
    }

    public function Downloads(): ?ArrayList
    {
        return !$this->sample->is('download') ? null : ArrayList::create(array_map(
            static fn (array $line): ArrayData => ArrayData::create([
                'Title' => $line['title'] . ' (pdf)',
                'Link' => Director::absoluteURL('download/sample'),
            ]),
            $this->sample->lines()
        ));
    }

    public function Totals(): ArrayList
    {
        $totals = ArrayList::create([$this->amount(
            _t('SilverShop\\Model\\Order.SubTotal', 'Sub-total'),
            $this->money($this->sample->subTotal())
        )]);
        foreach ($this->sample->extras() as $label => $amount) {
            $totals->push($this->amount($label, $this->money($amount)));
        }

        return $totals;
    }

    protected function lineList(): array
    {
        $lines = [];
        foreach ($this->sample->lines() as $line) {
            $isMeasured = is_float($line['quantity']);
            $lines[] = $this->line(
                $line['title'],
                [...$line['details'], OrderLineText::singleton()->quantity(
                    $isMeasured ? Measure::number($line['quantity']) : (string) $line['quantity'],
                    $line['price'],
                    $isMeasured,
                    $isMeasured ? 'm' : ''
                )],
                $this->money($line['price'] * $line['quantity']),
                $this->photo($line['image'])
            );
        }

        return $lines;
    }

    protected function deliveryRow(): OrderRow
    {
        $row = parent::deliveryRow();
        if ($this->sample->isPickup()) {
            $row->Link = 'https://www.openstreetmap.org/';
            $row->LinkTitle = _t('SilverShop\\Storefront.EmailRoute', 'Directions');
        }

        return $row;
    }

    protected function payment(): OrderPayment
    {
        return $this->sample->payment();
    }

    protected function hasDelivery(): bool
    {
        return !$this->sample->is('download');
    }

    protected function withdrawal(): ?ModelData
    {
        if ($this->sample->is('bare')) {
            return null;
        }
        $say = $this->sample->say(...);
        $lines = [['Text' => $say(
            'You can withdraw until 14 days after you receive the order.',
            'Herroepen kan tot en met 14 dagen na ontvangst.'
        )]];
        if ($this->sample->is('delivery-time')) {
            $lines[] = ['Text' => $this->sample->lines()[1]['title'] . $say(
                " can't be withdrawn: Made with your own text",
                ' is uitgesloten van herroeping: Gemaakt met eigen tekst'
            )];
        }

        return ArrayData::create([
            'State' => $this->sample->is('business') ? 'business' : 'open',
            'Lines' => ArrayList::create(array_map(ArrayData::create(...), $lines)),
            'Link' => 'withdraw/1048?t=sample',
            'LinkTitle' => $say('Withdraw from my purchase', 'Mijn aankoop ongedaan maken'),
        ]);
    }

    /**
     * @param callable(): string $render
     */
    private function withSample(callable $render): string
    {
        Injector::nest();
        try {
            Injector::inst()->registerService(SampleDetails::create($this->sample), OrderDetails::class);

            return $render();
        } finally {
            Injector::unnest();
        }
    }
}
