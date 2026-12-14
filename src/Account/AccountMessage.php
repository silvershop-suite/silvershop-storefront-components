<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Account;

use SilverShop\ShopTools;
use SilverStripe\Model\ArrayData;

/**
 * One message for the next account page, after something was done: "The address has been removed". Kept in the
 * customer's session and shown once.
 */
final class AccountMessage
{
    private const KEY = 'SilverShopStorefront.AccountMessage';

    /**
     * @param string $tone good or bad
     */
    public static function set(string $text, string $tone = 'good'): void
    {
        ShopTools::getSession()->set(self::KEY, ['Text' => $text, 'Tone' => $tone === 'bad' ? 'bad' : 'good']);
    }

    /**
     * The message, once: Text and Tone.
     */
    public static function take(): ?ArrayData
    {
        $session = ShopTools::getSession();
        $message = $session->get(self::KEY);
        $session->clear(self::KEY);

        return is_array($message) && trim((string) ($message['Text'] ?? '')) !== ''
            ? ArrayData::create($message)
            : null;
    }
}
