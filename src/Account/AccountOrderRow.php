<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Account;

use SilverShop\Model\Order;
use SilverShop\Model\OrderItem;
use SilverShop\StorefrontComponents\Order\OrderDetails;
use SilverShop\StorefrontComponents\Order\OrderStatus;
use SilverStripe\Control\Controller;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\FieldType\DBDate;
use SilverStripe\ORM\FieldType\DBField;

/**
 * One order in the customer's list: number, the day it was ordered, where it stands, what is in it and the total. Its
 * link goes to the order in the account, never to another page that core's Order::Link() may give.
 */
class AccountOrderRow extends ModelData
{
    private ?string $state = null;

    public function __construct(private readonly Order $order, private readonly Controller $page)
    {
        parent::__construct();
    }

    public function Order(): Order
    {
        return $this->order;
    }

    public function Reference(): string
    {
        return (string) $this->order->Reference;
    }

    /**
     * The day it was ordered, not the day the cart was started.
     */
    public function Placed(): string
    {
        $placed = (string) ($this->order->Placed ?: $this->order->Created);
        /** @var DBDate $date */
        $date = DBField::create_field('Date', substr($placed, 0, 10));

        return (string) $date->Long();
    }

    /**
     * Year-month-day, for the <time> element.
     */
    public function PlacedISO(): string
    {
        return substr((string) ($this->order->Placed ?: $this->order->Created), 0, 10);
    }

    public function State(): string
    {
        return $this->state ??= OrderStatus::singleton()->state($this->order);
    }

    public function StateText(): string
    {
        return OrderStatus::singleton()->text($this->order);
    }

    public function Tone(): string
    {
        return OrderStatus::singleton()->tone($this->State());
    }

    /**
     * "Mug", or "Mug and 2 more".
     */
    public function Summary(): string
    {
        $items = $this->order->Items();
        $first = $items->first();
        if (!$first instanceof OrderItem) {
            return '';
        }
        $title = trim(strip_tags((string) $first->getTableTitle()));
        $more = $items->count() - 1;

        return $more > 0
            ? _t('SilverShop\\Storefront.AccountOrderMore', '{first} and {count} more', [
                'first' => $title,
                'count' => $more,
            ])
            : $title;
    }

    public function Total(): string
    {
        return OrderDetails::singleton()->money((float) $this->order->GrandTotal());
    }

    public function Link(): string
    {
        return (string) $this->page->Link('order/' . (int) $this->order->ID);
    }

    /**
     * To the payment on the order's page, while it waits for payment.
     */
    public function PayLink(): string
    {
        return $this->State() === OrderStatus::UNPAID && $this->order->canPay()
            ? $this->Link() . '#silvershop-order-pay'
            : '';
    }
}
