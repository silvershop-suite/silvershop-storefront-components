<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Order;

use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\ORM\FieldType\ShopCurrency;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;

/**
 * What the customer filled in and chose, as plain lines of text: the same in the checkout's review, on the thank-you
 * page and in the confirmation email. What an optional module adds is read through its fields and methods, so nothing
 * breaks without it.
 */
class OrderDetails
{
    use Injectable;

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
     * Where the order goes. Empty for one that is picked up.
     *
     * @return array<int, string>
     */
    public function deliveryAddress(Order $order): array
    {
        $address = $order->ShippingAddress();

        return $address->exists() && !$this->isPickup($order) ? $this->address($address) : [];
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
        $moment = $order->hasMethod('SelectedWindowSummary') ? trim((string) $order->SelectedWindowSummary()) : '';

        // "09:00–12:00" stays on one line.
        return str_replace('–', "\u{2060}–\u{2060}", $moment);
    }

    /**
     * The customer asked for delivery as soon as possible, instead of at a chosen time.
     */
    public function isAsap(Order $order): bool
    {
        return $order->hasMethod('IsAsapDelivery') && (bool) $order->IsAsapDelivery();
    }

    /**
     * The customer picks the order up (silvershop-suite/click-and-collect).
     */
    public function isPickup(Order $order): bool
    {
        return $order->hasMethod('IsPickup') && (bool) $order->IsPickup();
    }

    /**
     * The store's name and address, as safe HTML, when the order is picked up.
     */
    public function pickupStore(Order $order): string
    {
        return $this->isPickup($order) && $order->hasMethod('PickupLocationSummary')
            ? trim((string) $order->PickupLocationSummary())
            : '';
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
