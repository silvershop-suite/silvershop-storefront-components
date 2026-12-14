<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Account;

use Psr\Log\LoggerInterface;
use SilverShop\Extension\ShopConfigExtension;
use SilverShop\Model\Order;
use SilverShop\StorefrontComponents\Email\EmailShop;
use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Member;

/**
 * Tells the old email address that the account now has another one, so the owner notices when somebody else changed
 * it. Plain text, in the language of the page.
 */
final class AccountEmailChange
{
    /**
     * @return bool whether the message could be handed over for sending
     */
    public static function notify(Member $member, string $previous): bool
    {
        if (!Email::is_valid_address($previous)) {
            return false;
        }
        $shop = EmailShop::create(Order::create());
        $contact = $shop->Email();
        $lines = [
            _t('SilverShop\\Storefront.AccountEmailHello', 'Hello {name},', [
                'name' => trim((string) $member->FirstName),
            ]),
            '',
            _t(
                'SilverShop\\Storefront.AccountEmailNotice',
                'The email address of your account at {shop} was changed to {email} on {date}.',
                [
                    'shop' => $shop->Name(),
                    'email' => (string) $member->Email,
                    'date' => DBDatetime::now()->FormatFromSettings(),
                ]
            ),
            '',
            $contact !== ''
                ? _t(
                    'SilverShop\\Storefront.AccountEmailNotYou',
                    'Did you not do this? Then contact us right away at {contact}.',
                    ['contact' => $contact]
                )
                : _t(
                    'SilverShop\\Storefront.AccountEmailNotYouShop',
                    'Did you not do this? Then contact us right away.'
                ),
        ];
        $from = ShopConfigExtension::config()->get('email_from') ?: Email::config()->get('admin_email');
        try {
            $email = Email::create();
            if ($from) {
                $email->setFrom($from);
            }
            $email->setTo($previous)
                ->setSubject(_t(
                    'SilverShop\\Storefront.AccountEmailSubject',
                    'The email address of your account has been changed'
                ))
                ->text(implode("\n", $lines));
            $email->sendPlain();
        } catch (\Throwable $exception) {
            Injector::inst()->get(LoggerInterface::class)->warning(
                'The message about a changed email address could not be sent: ' . $exception->getMessage()
            );

            return false;
        }

        return true;
    }
}
