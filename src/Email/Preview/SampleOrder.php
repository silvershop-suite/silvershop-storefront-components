<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email\Preview;

use SilverShop\Model\Order;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Order\OrderPayment;

/**
 * An order of one case that only exists while the preview is shown. Nothing of it is saved. The products are those of
 * the shop, so the photos and prices look like the real ones.
 *
 * Texts for developers: Dutch in a Dutch preview, else English.
 */
final class SampleOrder
{
    /**
     * Name => what the preview calls it.
     */
    public const CASES = [
        'delivery-time' => 'Delivery at a chosen time, gift, engraving, paid',
        'delivery' => 'Delivery without a time, paid',
        'pickup-time' => 'Pick-up at a chosen time, still to pay',
        'pickup' => 'Pick-up without a time',
        'download' => 'Only downloads, paid',
        'open' => 'On invoice, still to pay',
        'payment' => 'Payment received later (short)',
        'reserved' => 'Amount reserved',
        'business' => 'Business, other billing address, notes',
        'discount' => 'Discount, paid for a part',
        'details' => 'Bundle and sold by measure',
        'forty' => '40 products',
        'long' => 'Long names, no photos',
        'bare' => 'A shop with only core',
    ];

    private const PRODUCTS = [
        ['Checked shirt', 'Geruit overhemd', 54.95],
        ['Wooden cutting board', 'Houten snijplank', 34.95],
        ['Black mug', 'Zwarte mok', 12.5],
        ['Citrus press', 'Citruspers', 17.95],
    ];

    /** @var array<int, array{title: string, price: float, image: mixed}>|null */
    private ?array $products = null;

    public function __construct(public readonly string $case, public readonly string $locale)
    {
    }

    public function order(): Order
    {
        return Order::create()->update([
            'Reference' => '01048',
            'Placed' => date('Y-m-d H:i:s'),
            'Status' => $this->payment()->state === OrderPayment::PAID ? 'Paid' : 'Unpaid',
            'FirstName' => $this->name()[0],
            'Surname' => $this->name()[1],
            'Email' => $this->email(),
            'Locale' => $this->locale,
            'Notes' => $this->is('business') ? $this->say('Please ring twice.', 'Graag twee keer bellen.') : '',
        ]);
    }

    public function is(string ...$cases): bool
    {
        return in_array($this->case, $cases, true);
    }

    public function say(string $english, string $dutch): string
    {
        return str_starts_with($this->locale, 'nl') ? $dutch : $english;
    }

    /**
     * @return array{string, string}
     */
    public function name(): array
    {
        return $this->is('long')
            ? ['Maximiliana-Wilhelmina', 'van Schuylenburgh-Oldenbarneveldt']
            : ['Lotte', 'de Vries'];
    }

    public function email(): string
    {
        return $this->is('long')
            ? 'maximiliana-wilhelmina.van.schuylenburgh-oldenbarneveldt@example-company-with-a-long-name.example.com'
            : 'lotte@example.com';
    }

    public function isPickup(): bool
    {
        return $this->is('pickup', 'pickup-time');
    }

    /**
     * A quantity with decimals is in metres.
     *
     * @return array<int, array{
     *     title: string, price: float, image: mixed, quantity: int|float, details: array<int, string>
     * }>
     */
    public function lines(): array
    {
        $products = $this->products();
        $size = $this->say('Size: M, Colour: blue', 'Maat: M, Kleur: blauw');
        $engraving = $this->say('Engraving: “Grandpa, 80 years”', 'Gravure: “Opa, 80 jaar”');
        $lines = [];
        for ($i = 0; $i < ($this->is('forty') ? 40 : 2); $i++) {
            $lines[] = $products[$i % count($products)] + [
                'quantity' => $i === 0 && $this->is('pickup-time', 'delivery', 'bare') ? 2 : 1,
                'details' => match (true) {
                    $this->is('delivery-time', 'forty') => [$i % 2 ? $engraving : $size],
                    $this->is('business', 'open') => $i ? [] : [$size],
                    default => [],
                },
            ];
        }
        if ($this->is('long')) {
            $lines[0]['title'] = $this->say(
                'Handmade earthenware teapot with a bamboo handle and a matching coaster',
                'Handgemaakte aardewerken theepot met bamboe handvat en bijpassende onderzetter'
            );
            $lines[1]['title'] = 'Donaudampfschifffahrtselektrizitätenhauptbetriebswerkbauunterbeamtengesellschaft';
        }
        if ($this->is('details')) {
            $lines[0]['details'] = [$this->say('Per bundle: ', 'Per pakket: ') . implode(' + ', array_map(
                static fn (array $product): string => $product['title'],
                [...$products, ...$products]
            ))];
            $lines[1]['quantity'] = 1.5;
        }

        return $lines;
    }

    /**
     * What else is on the bill: label => amount.
     *
     * @return array<string, float>
     */
    public function extras(): array
    {
        return array_filter([
            $this->say('Gift wrapping', 'Cadeauverpakking') => $this->is('delivery-time') ? 3.5 : null,
            $this->say('Discount', 'Korting') => $this->is('discount') ? -5.0 : null,
            $this->say('Shipping', 'Verzending') . ' (' . $this->method() . ')' => $this->method() === '' ? null : 4.95,
            $this->say('Pick up in the store', 'Ophalen in de winkel') => $this->isPickup() ? 0.0 : null,
        ], static fn (?float $amount): bool => $amount !== null);
    }

    /**
     * The shipping method, when it is sent or brought.
     */
    public function method(): string
    {
        return match (true) {
            $this->isPickup(), $this->is('download', 'bare') => '',
            $this->is('delivery-time') => $this->say('Delivered by the shop', 'Bezorgen door de winkel'),
            default => 'PostNL',
        };
    }

    public function subTotal(): float
    {
        return array_sum(array_map(
            static fn (array $line): float => $line['price'] * $line['quantity'],
            $this->lines()
        ));
    }

    public function payment(): OrderPayment
    {
        $total = round($this->subTotal() + array_sum($this->extras()), 2);

        return match (true) {
            $this->is('reserved') => new OrderPayment(OrderPayment::RESERVED, 'Klarna', false, $total, 0, $total),
            $this->is('discount') => new OrderPayment(
                OrderPayment::OPEN,
                $this->say('Bank transfer', 'Overboeking'),
                true,
                $total,
                10,
                $total - 10
            ),
            $this->isPickup(), $this->is('bare') => new OrderPayment(OrderPayment::OPEN, '', true, $total, 0, $total),
            $this->is('open', 'business') => new OrderPayment(
                OrderPayment::OPEN,
                $this->say('Invoice', 'Factuur'),
                true,
                $total,
                0,
                $total
            ),
            default => new OrderPayment(OrderPayment::PAID, 'iDEAL', false, $total, $total),
        };
    }

    /**
     * @return array<int, array{title: string, price: float, image: mixed}>
     */
    private function products(): array
    {
        if ($this->products === null) {
            $this->products = [];
            foreach (Product::get()->filter('BasePrice:GreaterThan', 0)->sort('ID')->limit(4) as $product) {
                $this->products[] = [
                    'title' => (string) $product->Title,
                    'price' => (float) $product->BasePrice,
                    'image' => $this->is('long') ? null : $product->Image(),
                ];
            }
            foreach (array_slice(self::PRODUCTS, count($this->products)) as [$english, $dutch, $price]) {
                $this->products[] = [
                    'title' => $this->say($english, $dutch),
                    'price' => $price,
                    'image' => null,
                ];
            }
        }

        return $this->products;
    }
}
