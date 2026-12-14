<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverShop\Model\Order;
use SilverShop\ORM\FieldType\ShopCurrency;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Forms\CompositeField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldGroup;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\FormField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\i18n\i18n;
use SilverStripe\ORM\FieldType\DBField;

/**
 * The card form on core's payment page (`checkout/payment`, for a gateway that takes the card on the shop's own page)
 * and on the form to pay a placed order again: the part's labels in every language, autofill, the expiry date as one
 * group with a legend and a button that says what it charges. omnipay's own labels are English or poorly translated
 * ("Verstrijken").
 */
class CardFields
{
    use Injectable;

    private const KEY = 'SilverShop\\Storefront.';

    /**
     * omnipay's field => label key, default label, autocomplete token, numeric keyboard.
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: bool}>
     */
    private const FIELDS = [
        'name' => ['CheckoutCardName', 'Name on card', 'cc-name', false],
        'number' => ['CheckoutCardNumber', 'Card number', 'cc-number', true],
        'expiryMonth' => ['CheckoutCardMonth', 'Month', 'cc-exp-month', false],
        'expiryYear' => ['CheckoutCardYear', 'Year', 'cc-exp-year', false],
        'cvv' => ['CheckoutCardCode', 'Security code', 'cc-csc', true],
    ];

    /**
     * The literal field core adds for omnipay's Dummy test gateway.
     */
    private const DUMMY_NOTICE = 'dummypaymentmessage';

    /**
     * @param string|null $action the button that pays (default: the form's first)
     */
    public function apply(Form $form, ?Order $order, ?string $action = null): void
    {
        foreach ($form->Fields()->dataFields() as $field) {
            $key = $this->cardKey((string) $field->getName());
            if ($key !== null) {
                $this->label($field, $key);
            }
        }
        foreach ($this->groups($form->Fields()) as $group) {
            if ($group instanceof FieldGroup && $this->holdsExpiry($group)) {
                $group->setTitle(_t(self::KEY . 'CheckoutCardExpiry', 'Expiry date'));
                $group->addExtraClass('silvershop-checkout-card-expiry');
                $group->setFieldHolderTemplate('SilverShop/Storefront/Checkout/CardExpiry_holder');
            }
        }

        $notice = $form->Fields()->fieldByName(self::DUMMY_NOTICE);
        if ($notice instanceof LiteralField) {
            $notice->setContent(
                '<p class="silvershop-ui-message silvershop-ui-message--warning">'
                . Convert::raw2xml(_t(
                    self::KEY . 'CheckoutCardTest',
                    'Test payment: the card details are filled in for you and nothing is charged.'
                ))
                . '</p>'
            );
        }

        $button = $action === null ? $form->Actions()->first() : $form->Actions()->fieldByName($action);
        if ($button instanceof FormAction && $order instanceof Order) {
            // The amount core charges: it recalculates a cart right before paying.
            if ($order->IsCart()) {
                $order->calculate();
            }
            // Formatted like the order's total in the summary beside the form.
            $total = $order->dbObject('Total');
            $amount = DBField::create_field(
                $total ? $total::class : ShopCurrency::class,
                $order->TotalOutstanding(true)
            );
            $nice = strip_tags((string) ($amount->hasMethod('Nice') ? $amount->Nice() : $amount->forTemplate()));
            $button->setTitle(_t(self::KEY . 'CheckoutPayAmount', 'Pay {amount}', ['amount' => $nice]));
        }
    }

    private function label(FormField $field, string $key): void
    {
        [$label, $default, $autocomplete, $numeric] = self::FIELDS[$key];
        $field->setTitle(_t(self::KEY . $label, $default));
        $field->setAttribute('autocomplete', $autocomplete);
        if ($numeric) {
            $field->setAttribute('inputmode', 'numeric');
        }
        if ($key === 'number') {
            $field->setDescription(_t(self::KEY . 'CheckoutCardNumberHint', 'Digits only, without spaces'));
        }
        if ($key === 'cvv') {
            $field->setDescription(
                _t(self::KEY . 'CheckoutCardCodeHint', '3 or 4 digits, usually on the back of the card')
            );
        }
        if ($key === 'expiryMonth' && $field instanceof DropdownField) {
            $field->setSource($this->months());
        }
    }

    /**
     * The omnipay field a name stands for (core adds the fields without a prefix; a namespaced form ends with it).
     */
    private function cardKey(string $name): ?string
    {
        foreach (array_keys(self::FIELDS) as $key) {
            if ($name === $key || str_ends_with($name, '_' . $key)) {
                return $key;
            }
        }

        return null;
    }

    private function holdsExpiry(CompositeField $group): bool
    {
        foreach ($group->getChildren()->dataFields() as $field) {
            if ($this->cardKey((string) $field->getName()) === 'expiryMonth') {
                return true;
            }
        }

        return false;
    }

    /**
     * Every group of fields in the list, nested ones too.
     *
     * @return iterable<CompositeField>
     */
    private function groups(FieldList $fields): iterable
    {
        foreach ($fields as $field) {
            if ($field instanceof CompositeField) {
                yield $field;
                yield from $this->groups($field->getChildren());
            }
        }
    }

    /**
     * "01 - januari" in the visitor's language; omnipay writes the month names in English.
     *
     * @return array<int, string>
     */
    private function months(): array
    {
        $formatter = class_exists(\IntlDateFormatter::class)
            ? \IntlDateFormatter::create(
                i18n::get_locale(),
                \IntlDateFormatter::NONE,
                \IntlDateFormatter::NONE,
                'UTC',
                null,
                'LLLL'
            )
            : null;
        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $time = gmmktime(0, 0, 0, $month, 1, 2000);
            $name = $formatter ? (string) $formatter->format($time) : gmdate('F', $time);
            $months[$month] = sprintf('%02d - %s', $month, $name);
        }

        return $months;
    }
}
