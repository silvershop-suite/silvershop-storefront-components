<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Account;

use SilverShop\Forms\ShopAccountForm;
use SilverShop\Page\AccountPageController;
use SilverShop\StorefrontComponents\Form\UnsavedPasswordField;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\CompositeValidator;
use SilverStripe\Security\Member;
use SilverStripe\Security\Security;

/**
 * Core's form for the customer's details, on the account page with the part on: only the fields of
 * {@see AccountPart::$profile_fields} (every other field a module adds to the Member is left out, so it can't be saved
 * through the form either), and a new email address only with the current password. Afterwards the old address hears
 * of the change.
 *
 * @extends Extension<ShopAccountForm&static>
 */
class AccountFormExtension extends Extension
{
    /**
     * A field with its hint and error tied to it, for the screen reader.
     */
    public const FIELD_TEMPLATE = 'SilverShop/Storefront/Account/AccountField';

    private const AUTOCOMPLETE = [
        'FirstName' => 'given-name',
        'Surname' => 'family-name',
        'Email' => 'email',
    ];

    /**
     * The email address before this form was sent.
     */
    private ?string $previousEmail = null;

    public function updateShopAccountForm(): void
    {
        $form = $this->getOwner();
        $member = Security::getCurrentUser();
        if (!self::isOnAccountPage($form) || !$member instanceof Member) {
            return;
        }
        $fields = $form->Fields();
        $allowed = (array) AccountPart::config()->get('profile_fields');
        foreach (array_keys($fields->dataFields()) as $name) {
            if (!in_array($name, $allowed, true)) {
                $fields->removeByName($name, true);
            }
        }
        foreach ($fields->dataFields() as $name => $field) {
            if (isset(self::AUTOCOMPLETE[$name])) {
                $field->setAttribute('autocomplete', self::AUTOCOMPLETE[$name]);
            }
            if ($field instanceof TextField) {
                $field->setFieldHolderTemplate(self::FIELD_TEMPLATE);
            }
        }
        $fields->dataFieldByName('Email')?->setAttribute('type', 'email');

        if (AccountPart::config()->get('email_needs_password') && $fields->dataFieldByName('Email')) {
            $password = UnsavedPasswordField::create(
                'CurrentPassword',
                _t('SilverShop\\Storefront.AccountCurrentPassword', 'Current password')
            );
            $password->setDescription(_t(
                'SilverShop\\Storefront.AccountCurrentPasswordHint',
                'Only needed to change the email address.'
            ));
            $password->setAttribute('autocomplete', 'current-password');
            $password->setFieldHolderTemplate(self::FIELD_TEMPLATE);
            $fields->insertAfter('Email', $password);
            $password->setForm($form);
            $password->setAttribute('aria-describedby', $password->ID() . '_hint');

            $validator = $form->getValidator();
            $form->setValidator(CompositeValidator::create(array_values(array_filter([
                $validator,
                EmailChangeValidator::create(),
            ]))));
            $this->previousEmail = (string) $member->Email;
        }
        $form->Actions()->fieldByName('action_submit')?->setTitle(_t('SilverShop\\Storefront.AccountSave', 'Save'));
    }

    /**
     * After saving: a changed email address is told to the old address.
     *
     * @param array<string, mixed> $data
     */
    public function updateShopAccountFormResponse(
        mixed $request,
        Form $form,
        array $data,
        HTTPResponse|bool|null &$response
    ): void {
        $member = Security::getCurrentUser();
        $previous = trim((string) $this->previousEmail);
        $isChanged = $member instanceof Member
            && $previous !== ''
            && strcasecmp($previous, trim((string) $member->Email)) !== 0;
        if (!$isChanged) {
            return;
        }
        $isSent = AccountEmailChange::notify($member, $previous);
        $form->sessionMessage($isSent
            ? _t(
                'SilverShop\\Storefront.AccountEmailChanged',
                'Your details have been saved. A message about the new email address went to {email}.',
                ['email' => $previous]
            )
            : _t('SilverShop\\Forms\\ShopAccountForm.DetailsSaved', 'Your details have been saved'), 'good');
    }

    private static function isOnAccountPage(Form $form): bool
    {
        return $form->getController() instanceof AccountPageController && AccountPart::isEnabled();
    }
}
