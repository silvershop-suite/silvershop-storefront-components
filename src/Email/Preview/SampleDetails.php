<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email\Preview;

use SilverShop\Model\Order;
use SilverShop\StorefrontComponents\Order\OrderDetails;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\FieldType\DBDate;
use SilverStripe\ORM\FieldType\DBField;

/**
 * What the customer of a {@see SampleOrder} filled in and chose, also when the module for it isn't installed.
 */
class SampleDetails extends OrderDetails
{
    public function __construct(private readonly SampleOrder $sample)
    {
    }

    public function contact(Order $order): array
    {
        $lines = [implode(' ', $this->sample->name()), $this->sample->email(), '06 12345678'];
        if ($this->sample->is('business')) {
            array_splice($lines, 1, 0, ['Voorbeeld & Zonen BV']);
            $lines[] = _t(
                'SilverShop\\Storefront.CheckoutReviewVat',
                'VAT number: {number}',
                ['number' => 'NL123456789B01']
            );
        }

        return $lines;
    }

    public function deliveryAddress(Order $order): array
    {
        return $this->sample->isPickup() ? [] : [
            implode(' ', $this->sample->name()),
            'Voorbeeldstraat 24',
            '1234 AB Voorbeeldstad',
        ];
    }

    public function billingAddress(Order $order): array
    {
        return match (true) {
            $this->sample->isPickup() => [],
            $this->sample->is('business') => ['Voorbeeld & Zonen BV', 'Kantoorweg 9', '1234 EF Voorbeeldstad'],
            default => [implode(' ', $this->sample->name()), 'Voorbeeldstraat 24', '1234 AB Voorbeeldstad'],
        };
    }

    public function hasSameAddress(Order $order): bool
    {
        return !$this->sample->is('business');
    }

    public function moment(Order $order): string
    {
        if (!$this->sample->is('delivery-time', 'pickup-time')) {
            return '';
        }
        /** @var DBDate $date */
        $date = DBField::create_field('Date', date('Y-m-d', strtotime('+2 days')));

        return $date->Format('EEEE d MMMM y') . ' · 13:00–17:00';
    }

    public function isAsap(Order $order): bool
    {
        return false;
    }

    public function isPickup(Order $order): bool
    {
        return $this->sample->isPickup();
    }

    public function pickupStore(Order $order): string
    {
        return $this->sample->isPickup() ? 'De Voorbeeldwinkel<br>Marktplein 5<br>1234 CD Voorbeeldstad' : '';
    }

    public function shippingMethod(Order $order): ?ModelData
    {
        return $this->sample->method() === '' ? null : ArrayData::create([
            'Name' => $this->sample->method(),
            'Description' => $this->sample->say('1 to 2 working days', '1 tot 2 werkdagen'),
        ]);
    }

    public function gift(Order $order): array
    {
        return !$this->sample->is('delivery-time') ? [] : [
            $this->sample->say('Brown paper with a ribbon', 'Kraftpapier met lint'),
            $this->sample->say('To: Grandpa', 'Voor: Opa'),
            $this->sample->say('From: Lotte & Sam', 'Van: Lotte & Sam'),
            $this->sample->say(
                '“Happy birthday! See you on Sunday.”',
                '“Van harte gefeliciteerd! Tot zondag.”'
            ),
        ];
    }
}
