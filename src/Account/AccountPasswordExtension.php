<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Account;

use SilverShop\Page\AccountPageController;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Extension;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Security\Member;

/**
 * "Your password has been changed" on the account page, only when it really was: core's form says nothing after a
 * change.
 *
 * @extends Extension<Member&static>
 */
class AccountPasswordExtension extends Extension
{
    public function onAfterChangePassword(mixed $password, ValidationResult $result): void
    {
        if (
            $result->isValid()
            && Controller::curr() instanceof AccountPageController
            && AccountPart::isEnabled()
        ) {
            AccountMessage::set(_t('SilverShop\\Storefront.AccountPasswordChanged', 'Your password has been changed.'));
        }
    }
}
