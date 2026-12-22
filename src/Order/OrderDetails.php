<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Order;

use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\ORM\FieldType\ShopCurrency;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Extension;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;

/**
 * What the customer filled in and chose, as plain lines of text: the same in the checkout's review, on the thank-you
 * page and in the confirmation email. What an optional module adds is read through its fields and methods, so nothing
 * breaks without it.
 */
class OrderDetails
{
    use Configurable;
    use Injectable;

    /**
     * The order extension of silvershop-suite/click-and-collect: the order is picked up in a store of the shop.
     */
    private static string $store_pickup_extension = 'SilverShop\\ClickAndCollect\\Extension\\OrderPickupExtension';

    /**
     * The order extension of silvershop-suite/shipping-myparcel: the carrier's delivery options, among them a parcel
     * point to collect from.
     */
    private static string $parcel_point_extension = 'SilverShop\\ShippingMyParcel\\Extension\\MyParcelOrderExtension';

    /**
     * Name, company, email, phone and VAT number.
     *
     * @return array<int, string>
     */
    public function contact(Order $order): array
    {
        $shipping = $order->ShippingAddress();
        $billing = $order->BillingAddress();
        $lines = array_values(array_unique(array_filter([
            trim($order->FirstName . ' ' . $order->Surname),
            trim((string) ($billing->Company ?: $shipping->Company)),
            (string) $order->Email,
            trim((string) ($shipping->Phone ?: $billing->Phone)),
        ])));
        // The VAT number of a business order (silvershop-suite/vat-compliance).
        $vat = $order->hasField('VATNumber') ? trim((string) $order->getField('VATNumber')) : '';
        if ($vat !== '') {
            $lines[] = _t('SilverShop\\Storefront.CheckoutReviewVat', 'VAT number: {number}', ['number' => $vat]);
        }

        return $lines;
    }

    /**
     * @return array<int, string>
     */
    public function address(Address $address): array
    {
        $lines = $this->layoutLines($address);
        // A business order's company name heads the address, also where the country's layout leaves it out.
        $company = trim((string) $address->Company);
        if ($company !== '' && !in_array($company, $lines, true)) {
            array_unshift($lines, $company);
        }

        return $lines;
    }

    /**
     * There is something to deliver or pick up ({@see OrderDelivery}).
     */
    public function hasDelivery(Order $order): bool
    {
        return OrderDelivery::singleton()->isNeeded($order);
    }

    /**
     * Where the order goes. Empty for one that is picked up, or with nothing to deliver.
     *
     * @return array<int, string>
     */
    public function deliveryAddress(Order $order): array
    {
        $address = $order->ShippingAddress();

        return $address->exists() && !$this->isPickup($order) && $this->hasDelivery($order)
            ? $this->address($address)
            : [];
    }

    /**
     * @return array<int, string>
     */
    public function billingAddress(Order $order): array
    {
        $address = $order->BillingAddress();

        return $address->exists() ? $this->address($address) : [];
    }

    /**
     * The billing address is the delivery address, or a copy of it.
     */
    public function hasSameAddress(Order $order): bool
    {
        if ((int) $order->BillingAddressID === (int) $order->ShippingAddressID) {
            return true;
        }

        return $this->address($order->BillingAddress()) === $this->address($order->ShippingAddress());
    }

    /**
     * The chosen delivery or pick-up date and time (silvershop-suite/delivery-scheduling), or empty.
     */
    public function moment(Order $order): string
    {
        $moment = $order->hasMethod('SelectedWindowSummary') && $this->asksMoment($order)
            ? trim((string) $order->SelectedWindowSummary())
            : '';

        // "09:00–12:00" stays on one line.
        return str_replace('–', "\u{2060}–\u{2060}", $moment);
    }

    /**
     * The customer asked for delivery as soon as possible, instead of at a chosen time.
     */
    public function isAsap(Order $order): bool
    {
        return $order->hasMethod('IsAsapDelivery') && (bool) $order->IsAsapDelivery() && $this->asksMoment($order);
    }

    /**
     * Whether the chosen shipping method lets the customer choose a moment: delivery-scheduling's per-method
     * `ScheduleChoice` "none" (a carrier that plans its own delivery) leaves a moment saved for another method out. So
     * does an order with nothing to deliver.
     */
    private function asksMoment(Order $order): bool
    {
        $method = $this->shippingMethod($order);

        return $this->hasDelivery($order) && (!$method instanceof DataObject || !$method->hasField('ScheduleChoice')
            || (string) $method->getField('ScheduleChoice') !== 'none');
    }

    /**
     * The customer picks the order up (silvershop-suite/click-and-collect).
     */
    public function isPickup(Order $order): bool
    {
        return $order->hasMethod('IsPickup') && (bool) $order->IsPickup();
    }

    /**
     * The store's name and address, as safe HTML, when the order is picked up in a store (click-and-collect). Asked
     * of that module's own extension: shipping-myparcel adds a method of the same name for its parcel point.
     */
    public function pickupStore(Order $order): string
    {
        if (!$this->isPickup($order)) {
            return '';
        }

        $extension = (string) static::config()->get('store_pickup_extension');

        return $this->askExtension($order, $extension, 'PickupLocationSummary');
    }

    /**
     * The carrier's parcel point the customer collects from (shipping-myparcel), as safe HTML: only with a shipping
     * method that sends the order, never next to a pickup in the shop's own store (a point chosen before the
     * customer switched to that pickup). shipping-myparcel itself clears its choice for a method it doesn't serve.
     */
    public function parcelPoint(Order $order): string
    {
        $isSent = $this->shippingMethod($order) instanceof DataObject && !$this->isPickup($order);
        if (!$isSent || !$order->hasMethod('IsMyParcelPickup') || !$order->IsMyParcelPickup()) {
            return '';
        }

        $extension = (string) static::config()->get('parcel_point_extension');

        $summary = $this->askExtension($order, $extension, 'MyParcelPickupSummary');
        // shipping-myparcel before 1.4 named it pickupLocationSummary(), which click-and-collect's
        // PickupLocationSummary() overrides on the order (method names ignore case): ask only that extension for it.
        return $summary !== '' ? $summary : $this->askExtension($order, $extension, 'pickupLocationSummary', false);
    }

    /**
     * Where the order goes after the method: the store (pickup) or the parcel point, as safe HTML.
     */
    public function deliveryPlace(Order $order): string
    {
        return $this->pickupStore($order) ?: $this->parcelPoint($order);
    }

    /**
     * A method of one module's extension on the order, called on that extension even when another module adds a
     * method with the same name (PHP method names ignore case). Without that extension: the order's own method of
     * that name, if any and `$orOrder`.
     */
    private function askExtension(Order $order, string $extension, string $method, bool $orOrder = true): string
    {
        $instance = $extension !== '' && $order->hasExtension($extension)
            ? $order->getExtensionInstance($extension)
            : null;
        if (!$instance instanceof Extension || !method_exists($instance, $method)) {
            return $orOrder && $order->hasMethod($method) ? trim((string) $order->$method()) : '';
        }
        $instance->setOwner($order);
        try {
            return trim((string) $instance->$method());
        } finally {
            $instance->clearOwner();
        }
    }

    /**
     * The chosen method of silvershop/shipping: Name and Description.
     */
    public function shippingMethod(Order $order): ?ModelData
    {
        $method = $order->hasMethod('ShippingMethod') ? $order->ShippingMethod() : null;

        return $method && $method->exists() ? $method : null;
    }

    /**
     * The gift options (silvershop-suite/gift-wrap): the wrapping, the names and the message. Empty when the order
     * isn't a gift.
     *
     * @return array<int, string>
     */
    public function gift(Order $order): array
    {
        if (!$order->hasField('IsGift') || !$order->getField('IsGift')) {
            return [];
        }
        $lines = [];
        $wrap = $order->hasMethod('GiftWrapOption') ? $order->GiftWrapOption() : null;
        if ($wrap && $wrap->exists()) {
            $lines[] = $order->hasMethod('GiftWrapLabel') ? (string) $order->GiftWrapLabel() : (string) $wrap->Title;
        }
        $names = [
            'GiftTo' => _t('SilverShop\\GiftWrap\\Extension\\GiftOrderExtension.GiftTo', 'To'),
            'GiftFrom' => _t('SilverShop\\GiftWrap\\Extension\\GiftOrderExtension.GiftFrom', 'From'),
        ];
        foreach ($names as $field => $label) {
            $name = $order->hasField($field) ? trim((string) $order->getField($field)) : '';
            if ($name !== '') {
                $lines[] = $label . ': ' . $name;
            }
        }
        $message = trim((string) $order->getField('GiftMessage'));
        if ($message !== '') {
            $lines[] = '“' . $message . '”';
        }

        return $lines ?: [_t('SilverShop\\Storefront.CheckoutReviewGiftYes', 'Yes, this is a gift')];
    }

    /**
     * An amount in the notation of the shop, as plain text: it goes into a sentence.
     */
    public function money(float $amount): string
    {
        /** @var ShopCurrency $money */
        $money = DBField::create_field(ShopCurrency::class, $amount);

        return html_entity_decode(strip_tags($money->Nice()));
    }

    /**
     * The lines under each other, safe to show.
     *
     * @param array<int, string> $lines
     */
    public function html(array $lines): DBHTMLText
    {
        /** @var DBHTMLText $html */
        $html = DBField::create_field('HTMLFragment', implode('<br>', array_map(
            static fn (string $line): string => str_replace("\n", '<br>', Convert::raw2xml(
                str_replace(["\r\n", "\r"], "\n", $line)
            )),
            $lines
        )));

        return $html;
    }

    /**
     * @return array<int, string>
     */
    private function layoutLines(Address $address): array
    {
        // The country's own layout when silvershop-suite/address-formats is installed ("2132 JE Hoofddorp").
        if ($address->hasMethod('FormattedAddressLines')) {
            $lines = [];
            foreach ($address->FormattedAddressLines() as $line) {
                $lines[] = trim((string) $line->Line);
            }
            $lines = array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
            if ($lines) {
                return $lines;
            }
        }
        $lines = array_map('trim', explode("\n", $address->toString("\n")));

        return array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
    }
}
