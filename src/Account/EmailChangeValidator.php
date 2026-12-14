<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Account;

use SilverStripe\Core\Injector\Injector;
use SilverStripe\Forms\Validation\Validator;
use SilverStripe\Security\Member;
use SilverStripe\Security\MemberAuthenticator\MemberAuthenticator;
use SilverStripe\Security\Security;

/**
 * A new email address only with the current password: whoever finds an account open on a computer can't take it over by
 * changing the address and asking for a new password. A wrong password counts as a failed login, so trying many
 * locks the account as a login would.
 */
class EmailChangeValidator extends Validator
{
    /**
     * @param array<string, mixed> $data
     */
    public function php($data): bool
    {
        $member = Security::getCurrentUser();
        if (!$member instanceof Member || !array_key_exists('Email', $data)) {
            return true;
        }
        $new = mb_strtolower(trim((string) $data['Email']));
        if ($new === mb_strtolower(trim((string) $member->Email))) {
            return true;
        }

        $password = (string) ($data['CurrentPassword'] ?? '');
        if ($password === '') {
            $this->validationError('CurrentPassword', _t(
                'SilverShop\\Storefront.AccountPasswordForEmail',
                'Fill in your current password to change the email address.'
            ), 'required');

            return false;
        }
        $result = Injector::inst()->get(MemberAuthenticator::class)->checkPassword($member, $password);
        if (!$result->isValid()) {
            $member->registerFailedLogin();
            $this->validationError('CurrentPassword', _t(
                'SilverShop\\Storefront.AccountPasswordWrong',
                'This is not your current password.'
            ));

            return false;
        }

        return true;
    }
}
