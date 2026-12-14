<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Checkout;

use SilverShop\Checkout\Checkout;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\ConfirmedPasswordField;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormField;
use SilverStripe\Forms\PasswordField;
use SilverStripe\Security\Member;

/**
 * The account section of the one-page checkout as a choice: core's Membership component (password, and a second email
 * address field) reads as required, while core already orders as a guest when the password stays empty. The part
 * shows one unticked box, "Create an account for next time", with the password under it (the script hides it until
 * the box is ticked); the account uses the contact email address. On the server the password only counts with the box
 * ticked ({@see self::filter()}), so without script nothing changes for a guest. A shop that requires an account
 * (`CheckoutConfig.membership_required`) keeps core's fields.
 */
class AccountChoice
{
    use Injectable;

    public const FIELD = 'SilverShopCreateAccount';

    private const MEMBERSHIP = 'SilverShop-Checkout-Component-Membership_';

    private const CONTACT_EMAIL = 'SilverShop-Checkout-Component-CustomerDetails_Email';

    public function isChoice(): bool
    {
        return !Checkout::membership_required();
    }

    /**
     * The fields of the account section: the tick box first, then core's fields without the second email address
     * (core takes the contact one for the account).
     *
     * @param list<FormField> $fields
     * @return list<FormField>
     */
    public function fields(Form $form, array $fields, bool $ticked): array
    {
        if (!$this->isChoice() || !$this->passwordField($form)) {
            return $fields;
        }
        $identifier = self::MEMBERSHIP . Member::config()->get('unique_identifier_field');
        $hasContactEmail = $form->Fields()->dataFieldByName(self::CONTACT_EMAIL) !== null;
        $kept = array_values(array_filter(
            $fields,
            static fn (FormField $field): bool => !$hasContactEmail || $field->getName() !== $identifier
        ));
        $box = CheckboxField::create(
            self::FIELD,
            _t('SilverShop\\Storefront.CheckoutCreateAccount', 'Create an account for next time')
        )->setValue($ticked)->addExtraClass('silvershop-checkout-create-account');

        return [$box, ...$kept];
    }

    /**
     * Before the form is checked: without the box ticked the password is dropped, so core places a guest order. With
     * the box ticked and no password, the message for the password field (else null).
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, mixed>, 1: ?string}
     */
    public function filter(Form $form, array $data): array
    {
        $field = $this->passwordField($form);
        if (!$field || !$form->Fields()->dataFieldByName(self::FIELD)) {
            return [$data, null];
        }
        $name = (string) $field->getName();
        if (empty($data[self::FIELD])) {
            $empty = $field instanceof ConfirmedPasswordField ? ['_Password' => '', '_ConfirmPassword' => ''] : '';
            $field->setValue($empty);
            $data[$name] = '';

            return [$data, null];
        }
        $password = $data[$name] ?? '';
        $password = is_array($password) ? (string) ($password['_Password'] ?? '') : (string) $password;

        return [$data, $password === '' ? _t(
            'SilverShop\\Storefront.CheckoutAccountPassword',
            'Choose a password to create the account.'
        ) : null];
    }

    public function passwordFieldName(): string
    {
        return self::MEMBERSHIP . 'Password';
    }

    private function passwordField(Form $form): ConfirmedPasswordField|PasswordField|null
    {
        $field = $form->Fields()->dataFieldByName($this->passwordFieldName());

        return $field instanceof ConfirmedPasswordField || $field instanceof PasswordField ? $field : null;
    }
}
