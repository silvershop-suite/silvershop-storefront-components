<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email;

use SilverShop\Extension\ShopConfigExtension;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\StorefrontComponents\Order\OrderDetails;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\Director;
use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Convert;
use SilverStripe\i18n\i18n;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\Versioned\Versioned;

/**
 * Who sends the email: the shop's name, logo, address and contact details, as far as the shop filled them in. They
 * come from silvershop-suite/store-profile (and the registration number from silvershop-suite/invoicing); without
 * those there is the site's title and the address the email comes from.
 */
class EmailShop extends ModelData
{
    private const CONTACT = 'SilverShop/Storefront/Email/EmailContact';

    private SiteConfig $config;

    public function __construct(private readonly Order $order)
    {
        parent::__construct();
        $this->config = SiteConfig::current_site_config();
    }

    public function Name(): string
    {
        $name = $this->config->hasMethod('StoreProfileName') ? trim((string) $this->config->StoreProfileName()) : '';

        return $name !== '' ? $name : trim((string) $this->config->Title);
    }

    /**
     * The company behind the shop, when it has another name.
     */
    public function LegalName(): string
    {
        $name = $this->setting('LegalName');

        return $name === $this->Name() ? '' : $name;
    }

    public function Link(): string
    {
        return Director::absoluteBaseURL();
    }

    public function Logo(): EmailLogo
    {
        return EmailLogo::create();
    }

    /**
     * Where a customer's question can go. Without a contact address it is the address the email comes from, unless
     * nobody reads that.
     */
    public function Email(): string
    {
        $contact = $this->setting('ContactEmail');
        if ($contact !== '') {
            return $contact;
        }
        foreach ([ShopConfigExtension::config()->get('email_from'), Email::config()->get('admin_email')] as $sender) {
            $address = is_array($sender) ? (string) array_key_first($sender) : (string) $sender;
            if (Email::is_valid_address($address)) {
                return preg_match('/^(no|not|do-?not|geen)[-_.]?(reply|antwoord)/i', $address) ? '' : $address;
            }
        }

        return '';
    }

    public function Phone(): string
    {
        return $this->setting('ContactPhone');
    }

    /**
     * "Marktplein 5, 1234 CD Voorbeeldstad". With the country for an order from another one.
     */
    public function Address(): string
    {
        $street = $this->setting('StoreStreet');
        $city = $this->setting('StoreCity');
        if ($street === '' || $city === '') {
            return '';
        }
        $country = $this->setting('StoreCountryCode');
        $address = Address::create([
            'Address' => $street,
            'AddressLine2' => $this->setting('StoreAddressLine2'),
            'City' => $city,
            'State' => $this->setting('StoreRegion'),
            'PostalCode' => $this->setting('StorePostcode'),
            'Country' => $country,
        ]);
        $lines = OrderDetails::singleton()->address($address);
        $order = $this->order;
        $delivery = $order->ShippingAddress()->exists() ? $order->ShippingAddress() : $order->BillingAddress();
        $customer = $delivery->exists() ? (string) $delivery->Country : '';
        if ($country !== '' && ($customer === '' || strcasecmp($customer, $country) === 0)) {
            $lines = array_diff($lines, [$country, i18n::getData()->countryName($country)]);
        }

        return implode(', ', $lines);
    }

    /**
     * The company's numbers on one line.
     */
    public function Numbers(): string
    {
        $registration = $this->setting('InvoiceRegistrationNumber');
        $vat = $this->setting('VatNumber') ?: $this->setting('InvoiceVatNumber');

        return implode(', ', array_filter([
            $registration !== '' ? _t(
                'SilverShop\\Storefront.EmailRegistration',
                'Company number {number}',
                ['number' => $registration]
            ) : '',
            $vat !== '' ? _t('SilverShop\\Storefront.EmailVat', 'VAT number {number}', ['number' => $vat]) : '',
        ]));
    }

    /**
     * "Email info@example.com or call 020 123 45 67, and mention the order number."
     */
    public function Questions(): DBHTMLText
    {
        $hasEmail = $this->Email() !== '';
        $places = ['email' => '{email}', 'phone' => '{phone}'];
        $text = match (true) {
            $hasEmail && $this->Phone() !== '' => _t(
                'SilverShop\\Storefront.EmailQuestionsBoth',
                'Email {email} or call {phone}, and mention the order number.',
                $places
            ),
            $hasEmail => _t(
                'SilverShop\\Storefront.EmailQuestionsEmail',
                'Email {email} and mention the order number.',
                $places
            ),
            default => _t(
                'SilverShop\\Storefront.EmailQuestionsPhone',
                'Call {phone} and mention the order number.',
                $places
            ),
        };
        $phone = sprintf(
            '<span style="%s">%s</span>',
            EmailStyles::style('nowrap'),
            Convert::raw2xml($this->Phone())
        );
        $link = trim((string) $this->renderWith(self::CONTACT)->RAW());
        /** @var DBHTMLText $field */
        $field = DBField::create_field('HTMLFragment', strtr(Convert::raw2xml($text), [
            '{email}' => $link,
            '{phone}' => $phone,
        ]));

        return $field;
    }

    /**
     * Opens an email to the shop with the order number in the subject.
     */
    public function QuestionLink(): string
    {
        $email = $this->Email();

        return $email === '' ? '' : 'mailto:' . $email . '?subject=' . rawurlencode(_t(
            'SilverShop\\Storefront.EmailSubject',
            'Order {number}',
            ['number' => (string) $this->order->Reference]
        ));
    }

    /**
     * The shop's page with its terms (core's setting): Title and Link.
     */
    public function Terms(): ?ArrayData
    {
        $id = (int) $this->setting('TermsPageID');
        if ($id === 0) {
            return null;
        }

        // In the CMS a link would go to the draft.
        return Versioned::withVersionedMode(static function () use ($id): ?ArrayData {
            Versioned::set_stage(Versioned::LIVE);
            $page = SiteTree::get()->byID($id);

            return $page ? ArrayData::create(['Title' => $page->Title, 'Link' => $page->AbsoluteLink()]) : null;
        });
    }

    private function setting(string $name): string
    {
        return $this->config->hasField($name) ? trim((string) $this->config->getField($name)) : '';
    }
}
