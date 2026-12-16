<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Account;

use SilverShop\Model\Order;
use SilverShop\Model\OrderItem;
use SilverShop\StorefrontComponents\Order\OrderDetails;
use SilverShop\StorefrontComponents\Order\OrderStatus;
use SilverStripe\Control\Controller;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\FieldType\DBDate;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\ORM\FieldType\DBField;

/**
 * One order in the customer's list: number, the day it was ordered, where it stands, what is in it and the total. Its
 * link goes to the order in the account, never to another page that core's Order::Link() may give.
 */
class AccountOrderRow extends ModelData
{
    private const CARD_LINES = 4;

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

    public function IsCancelled(): bool
    {
        return in_array((string) $this->order->Status, ['AdminCancelled', 'MemberCancelled'], true);
    }

    /**
     * The steps of the progress line: Title, State (done, current, pending or future), Time and Note. Confirmed, Paid,
     * Processing, Shipped, Delivered, from core's status; a payment being confirmed shows on Paid.
     *
     * @return ArrayList<ArrayData>
     */
    public function Steps(): ArrayList
    {
        $rank = match ((string) $this->order->Status) {
            'Paid' => 1,
            'Processing' => 2,
            'Sent' => 3,
            'Complete' => 4,
            default => 0,
        };
        $pending = $this->State() === OrderStatus::PENDING;
        $steps = [
            ['StepConfirmed', 'Confirmed', (string) ($this->order->Placed ?: $this->order->Created)],
            ['StepPaid', 'Paid', (string) $this->order->Paid],
            ['StepProcessing', 'Processing', ''],
            ['StepShipped', 'Shipped', ''],
            ['StepDelivered', 'Delivered', ''],
        ];
        $list = ArrayList::create();
        foreach ($steps as $i => [$key, $default, $time]) {
            $state = $i < $rank ? 'done' : ($i === $rank ? 'current' : 'future');
            if ($pending) {
                $state = match ($i) {
                    0 => 'done',
                    1 => 'pending',
                    default => 'future',
                };
            }
            $list->push(ArrayData::create([
                'Title' => _t('SilverShop\\Storefront.' . $key, $default),
                'State' => $state,
                'Time' => $time !== '' && $state !== 'future' && $state !== 'pending' ? $this->nice($time) : '',
                'Note' => $state === 'pending'
                    ? _t('SilverShop\\Storefront.AwaitingConfirmation', 'Awaiting confirmation')
                    : '',
            ]));
        }

        return $list;
    }

    /**
     * The first lines, for the order card: what was ordered, with photo, name and quantity.
     *
     * @return ArrayList<OrderItem>
     */
    public function Lines(): ArrayList
    {
        return ArrayList::create(array_slice($this->shownItems(), 0, self::CARD_LINES));
    }

    /**
     * How many lines the order card leaves out.
     */
    public function MoreLines(): int
    {
        return max(0, count($this->shownItems()) - self::CARD_LINES);
    }

    /**
     * How many things were ordered (quantities added up).
     */
    public function ItemCount(): string
    {
        $quantity = (float) $this->order->Items()->sum('Quantity');

        return rtrim(rtrim(number_format($quantity, 2, '.', ''), '0'), '.');
    }

    /**
     * @return list<OrderItem>
     */
    private function shownItems(): array
    {
        return array_values(array_filter(
            $this->order->Items()->toArray(),
            static fn (OrderItem $item): bool => (bool) $item->ShowInTable()
        ));
    }

    private function nice(string $datetime): string
    {
        /** @var DBDatetime $date */
        $date = DBField::create_field('Datetime', $datetime);

        return (string) $date->Nice();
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
