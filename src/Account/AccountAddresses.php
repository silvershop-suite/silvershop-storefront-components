<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Account;

use SilverShop\Model\Address;
use SilverShop\StorefrontComponents\Order\OrderDetails;
use SilverStripe\Control\Controller;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Security\Member;
use SilverStripe\Security\SecurityToken;

/**
 * The customer's address book. A placed order points to the same address record as the address book, so an address
 * is never changed or deleted: a changed address is a new one that takes the old one's place, and a removed one only
 * leaves the address book (as core does). Old orders keep what was ordered with.
 */
final class AccountAddresses
{
    public const SHIPPING = 'DefaultShippingAddressID';

    public const BILLING = 'DefaultBillingAddressID';

    /**
     * The addresses in the order they were added, each with Lines (safe HTML), its defaults, its links and the
     * security token.
     *
     * @return ArrayList<ArrayData>
     */
    public static function of(Member $member, Controller $page): ArrayList
    {
        $list = ArrayList::create();
        foreach (self::book($member)->sort('ID') as $address) {
            $lines = OrderDetails::singleton()->address($address);
            $phone = trim((string) $address->Phone);
            if ($phone !== '' && !in_array($phone, $lines, true)) {
                $lines[] = $phone;
            }
            $list->push(ArrayData::create([
                'ID' => (int) $address->ID,
                'Name' => trim($address->FirstName . ' ' . $address->Surname),
                'Lines' => OrderDetails::singleton()->html($lines),
                'Summary' => implode(', ', $lines),
                'IsShipping' => (int) $member->getField(self::SHIPPING) === (int) $address->ID,
                'IsBilling' => (int) $member->getField(self::BILLING) === (int) $address->ID,
                'EditLink' => $page->Link('editaddress/' . (int) $address->ID),
                'DefaultLink' => $page->Link('defaultaddress'),
                'RemoveLink' => $page->Link('removeaddress'),
                'TokenName' => SecurityToken::inst()->getName(),
                'Token' => SecurityToken::inst()->getValue(),
            ]));
        }

        return $list;
    }

    /**
     * One of the customer's own addresses, or null.
     */
    public static function find(Member $member, int $id): ?Address
    {
        $address = $id > 0 ? $member->AddressBook()->byID($id) : null;

        return $address instanceof Address ? $address : null;
    }

    /**
     * Takes an address out of the address book. Where it was a default, the replacement takes its place, or else the
     * newest other address, or none: then the next new address becomes the default, as in core.
     */
    public static function retire(Member $member, Address $address, ?Address $replacement = null): void
    {
        $address->MemberID = 0;
        $address->write();

        $next = $replacement ?? self::book($member)->exclude('ID', $address->ID)->first();
        $changed = false;
        foreach ([self::SHIPPING, self::BILLING] as $field) {
            if ((int) $member->getField($field) === (int) $address->ID) {
                $member->setField($field, $next ? (int) $next->ID : 0);
                $changed = true;
            }
        }
        if ($changed) {
            $member->write();
        }
    }

    /**
     * @param string $field {@see self::SHIPPING} or {@see self::BILLING}
     */
    public static function makeDefault(Member $member, Address $address, string $field): void
    {
        if (in_array($field, [self::SHIPPING, self::BILLING], true)) {
            $member->setField($field, (int) $address->ID);
            $member->write();
        }
    }

    /**
     * @return \SilverStripe\ORM\DataList<Address>
     */
    private static function book(Member $member): \SilverStripe\ORM\DataList
    {
        /** @var \SilverStripe\ORM\DataList<Address> $book */
        $book = $member->AddressBook()->sort(['Created' => 'DESC', 'ID' => 'DESC']);

        return $book;
    }
}
