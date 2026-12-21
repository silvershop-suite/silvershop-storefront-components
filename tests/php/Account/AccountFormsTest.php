<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Account;

use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Config\Config;
use SilverStripe\Security\Member;

/**
 * The address book, the details and the password: core's forms, with what the part adds. An address that is changed is
 * a new one, so placed orders keep theirs; only the listed fields of the customer can be saved; a new email address
 * needs the password.
 */
class AccountFormsTest extends AccountTestCase
{
    public function testANewAddressBecomesTheDefault(): void
    {
        $this->logInAs($this->customer);
        $body = $this->page('account/addressbook');
        $this->assertStringContainsString('<title>Address Book</title>', $body);
        $this->assertStringContainsString('No addresses saved yet.', $body);
        $this->assertStringNotContainsString('<details class="silvershop-account-address-new"', $body, 'open');
        $tokens = ['FirstName' => 'given-name', 'Address' => 'address-line1', 'City' => 'address-level2'];
        $tokens += ['PostalCode' => 'postal-code', 'Country' => 'country', 'Phone' => 'tel'];
        foreach ($tokens as $name => $token) {
            $this->assertMatchesRegularExpression('/ name="' . $name . '"[^>]*autocomplete="' . $token . '"/', $body);
        }

        $response = $this->post('account/CreateAddressForm', $this->addressData('Dam 1'));
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('/account/addressbook', (string) $response->getHeader('Location'));

        $member = Member::get()->byID($this->customer->ID);
        $address = $member->AddressBook()->first();
        $this->assertSame('Dam 1', $address->Address);
        $this->assertSame((int) $address->ID, (int) $member->DefaultShippingAddressID);
        $this->assertSame((int) $address->ID, (int) $member->DefaultBillingAddressID);

        $body = $this->page('account/addressbook');
        $this->assertStringContainsString('role="status">The address has been saved.</p>', $body);
        $this->assertStringContainsString('Default Shipping Address', $body);
        $this->assertStringContainsString(
            'class="silvershop-account-section silvershop-account-address-new"',
            $body,
            'the form for a new one below the cards'
        );
    }

    public function testAChangedAddressIsANewOneSoAPlacedOrderKeepsItsAddress(): void
    {
        $old = $this->address($this->customer, 'Damrak 1');
        $this->setDefaults($old);
        $order = $this->order($this->customer, ['ShippingAddressID' => $old->ID, 'BillingAddressID' => $old->ID]);
        $this->logInAs($this->customer);

        $body = $this->page('account/editaddress/' . $old->ID);
        $this->assertStringContainsString('<title>Change address</title>', $body);
        $this->assertMatchesRegularExpression('#name="Address" value="Damrak 1"#', $body);
        $this->assertMatchesRegularExpression('#name="ReplacesAddressID" value="' . $old->ID . '"#', $body);

        $response = $this->post(
            'account/CreateAddressForm',
            $this->addressData('Rokin 9') + ['ReplacesAddressID' => $old->ID]
        );
        $this->assertSame(302, $response->getStatusCode(), (string) $response->getBody());

        $member = Member::get()->byID($this->customer->ID);
        $book = $member->AddressBook();
        $this->assertSame(['Rokin 9'], $book->column('Address'));
        $new = $book->first();
        $this->assertSame((int) $new->ID, (int) $member->DefaultShippingAddressID, 'the default moves along');
        $this->assertSame((int) $new->ID, (int) $member->DefaultBillingAddressID);

        $order = Order::get()->byID($order->ID);
        $this->assertSame('Damrak 1', $order->ShippingAddress()->Address, 'the order keeps its address');
        $this->assertSame('Damrak 1', Address::get()->byID($old->ID)->Address, 'never changed');
        $this->assertStringContainsString('The address has been changed.', $this->page('account/addressbook'));
    }

    public function testSomeoneElsesAddressCannotBeChangedOrRemoved(): void
    {
        $theirs = $this->address($this->member('grace@example.com', 'Grace'), 'Kalverstraat 5');
        $this->logInAs($this->customer);

        $this->assertSame(404, $this->get('account/editaddress/' . $theirs->ID)->getStatusCode());
        $this->assertSame(404, $this->post('account/removeaddress', ['AddressID' => $theirs->ID])->getStatusCode());
        $this->post('account/CreateAddressForm', $this->addressData('Rokin 9') + ['ReplacesAddressID' => $theirs->ID]);
        $this->assertSame(
            (int) $theirs->MemberID,
            (int) Address::get()->byID($theirs->ID)->MemberID,
            'still in their address book'
        );
    }

    public function testARemovedDefaultAddressIsNoLongerTheDefault(): void
    {
        $older = $this->address($this->customer, 'Damrak 1');
        $newer = $this->address($this->customer, 'Rokin 9');
        $this->setDefaults($newer);
        $this->logInAs($this->customer);

        $this->assertSame(404, $this->get('account/removeaddress?AddressID=' . $newer->ID)->getStatusCode(), 'a form');
        $response = $this->post('account/removeaddress', ['AddressID' => $newer->ID]);
        $this->assertSame(302, $response->getStatusCode());

        $member = Member::get()->byID($this->customer->ID);
        $this->assertSame(['Damrak 1'], $member->AddressBook()->column('Address'));
        $this->assertSame((int) $older->ID, (int) $member->DefaultShippingAddressID, 'the other one');
        $this->assertSame((int) $older->ID, (int) $member->DefaultBillingAddressID);
        $this->assertStringContainsString('The address has been removed.', $this->page('account/addressbook'));

        $this->post('account/removeaddress', ['AddressID' => $older->ID]);
        $member = Member::get()->byID($this->customer->ID);
        $this->assertSame(0, (int) $member->DefaultShippingAddressID, 'none left');
        $this->assertSame(0, (int) $member->DefaultBillingAddressID);
    }

    public function testAnAddressCanBeMadeTheDefaultForTheBill(): void
    {
        $home = $this->address($this->customer, 'Damrak 1');
        $work = $this->address($this->customer, 'Rokin 9');
        $this->setDefaults($home);
        $this->logInAs($this->customer);

        $this->post('account/defaultaddress', ['AddressID' => $work->ID, 'Use' => 'billing']);
        $member = Member::get()->byID($this->customer->ID);
        $this->assertSame((int) $home->ID, (int) $member->DefaultShippingAddressID);
        $this->assertSame((int) $work->ID, (int) $member->DefaultBillingAddressID);
    }

    public function testTheDetailsFormOnlyHasTheListedFields(): void
    {
        $this->logInAs($this->customer);
        $body = $this->page('account/editprofile');

        $this->assertStringContainsString('<title>Profile &amp; settings</title>', $body);
        $this->assertStringContainsString('name="FirstName"', $body);
        $this->assertStringContainsString('autocomplete="given-name"', $body);
        $this->assertMatchesRegularExpression('#name="CurrentPassword"[^>]*autocomplete="current-password"#', $body);
        $this->assertStringContainsString('name="CurrentPassword"', $body);
        $this->assertMatchesRegularExpression('#name="CurrentPassword"[^>]*aria-describedby="[^"]*_hint"#', $body);
        $this->assertStringNotContainsString('name="Locale"', $body);
        $this->assertStringContainsString('name="Password[_CurrentPassword]"', $body, 'core\'s password form');
    }

    public function testOtherFieldsCannotBeSavedEvenWhenSentByHand(): void
    {
        $this->logInAs($this->customer);
        $response = $this->post('account/EditAccountForm', [
            'FirstName' => 'Augusta',
            'Surname' => 'King',
            'Email' => 'ada@example.com',
            'Locale' => 'nl_NL',
            'FailedLoginCount' => '9',
            'action_submit' => '1',
        ]);
        $this->assertSame(302, $response->getStatusCode());

        $member = Member::get()->byID($this->customer->ID);
        $this->assertSame('Augusta', $member->FirstName);
        $this->assertSame('King', $member->Surname);
        $this->assertNotSame('nl_NL', (string) $member->Locale);
        $this->assertSame(0, (int) $member->FailedLoginCount);
    }

    public function testANewEmailAddressNeedsTheCurrentPassword(): void
    {
        $this->logInAs($this->customer);
        $data = ['FirstName' => 'Ada', 'Surname' => 'Lovelace', 'Email' => 'new@example.com', 'action_submit' => '1'];

        $this->post('account/EditAccountForm', $data);
        $this->assertSame('ada@example.com', Member::get()->byID($this->customer->ID)->Email, 'without');
        $body = $this->page('account/editprofile');
        $this->assertStringContainsString('Fill in your current password to change the email address.', $body);
        $this->assertStringContainsString('aria-invalid="true"', $body);

        $this->post('account/EditAccountForm', $data + ['CurrentPassword' => 'wrong']);
        $member = Member::get()->byID($this->customer->ID);
        $this->assertSame('ada@example.com', $member->Email, 'with a wrong one');
        $this->assertSame(1, (int) $member->FailedLoginCount, 'counted as a failed login');
        $this->assertStringContainsString('This is not your current password.', $this->page('account/editprofile'));

        $this->post('account/EditAccountForm', $data + ['CurrentPassword' => self::PASSWORD]);
        $this->assertSame('new@example.com', Member::get()->byID($this->customer->ID)->Email);
        $this->assertEmailSent('ada@example.com', null, '/email address of your account has been changed/');
        $this->assertStringContainsString(
            'A message about the new email address went to ada@example.com.',
            $this->page('account/editprofile')
        );
    }

    public function testTheSameEmailAddressNeedsNoPassword(): void
    {
        $this->logInAs($this->customer);
        $this->post('account/EditAccountForm', [
            'FirstName' => 'Ada',
            'Surname' => 'Byron',
            'Email' => 'ADA@example.com ',
            'action_submit' => '1',
        ]);

        $this->assertSame('Byron', Member::get()->byID($this->customer->ID)->Surname);
        $this->assertNull($this->findEmail('ada@example.com'));
    }

    public function testAChangedPasswordIsConfirmed(): void
    {
        $this->logInAs($this->customer);
        $body = $this->page('account/editprofile');
        preg_match_all('#<form[^>]*>#', $body, $tags);
        $forms = array_values(array_filter(
            $tags[0],
            static fn (string $tag): bool => str_contains($tag, 'ChangePassword')
        ));
        $this->assertNotEmpty($forms, 'core\'s password form');
        $passwordForm = strstr(substr($body, (int) strpos($body, $forms[0])), '</form>', true);
        $this->assertSame(
            4,
            substr_count((string) $passwordForm, 'class="silvershop-account-field"'),
            'the three fields and what holds them look like the fields of the details'
        );
        preg_match('#action="([^"]+)"#', $forms[0], $action);

        $this->post(html_entity_decode($action[1]), [
            'Password' => [
                '_CurrentPassword' => self::PASSWORD,
                '_Password' => 'Another horse battery 43!',
                '_ConfirmPassword' => 'Another horse battery 43!',
            ],
            'action_doChangePassword' => '1',
        ]);

        $this->assertStringContainsString(
            'role="status">Your password has been changed.</p>',
            $this->page('account/editprofile')
        );
    }

    public function testARefusedPasswordSaysWhyAtTheFields(): void
    {
        $this->logInAs($this->customer);
        $body = $this->page('account/editprofile');
        preg_match('#<form[^>]*ChangePassword[^>]*>#', $body, $form);
        preg_match('#action="([^"]+)"#', $form[0], $action);
        $this->post(html_entity_decode($action[1]), [
            'Password' => [
                '_CurrentPassword' => 'wrong',
                '_Password' => 'Another horse battery 43!',
                '_ConfirmPassword' => 'Another horse battery 43!',
            ],
            'action_doChangePassword' => '1',
        ]);

        $body = $this->page('account/editprofile');
        $this->assertStringNotContainsString('Your password has been changed.', $body);
        $this->assertMatchesRegularExpression('#<p class="silvershop-ui-error" id="([^"]*)_error">#', $body);
        $this->assertMatchesRegularExpression('#name="Password\[_CurrentPassword\]"[^>]*aria-invalid="true"#', $body);
    }

    public function testThePrivacyLineNamesTheShopsAddress(): void
    {
        Config::modify()->set(Email::class, 'admin_email', 'shop@example.com');
        $this->logInAs($this->customer);

        $this->assertStringContainsString('href="mailto:shop@example.com"', $this->page('account/editprofile'));
    }

    /**
     * @return array<string, string>
     */
    private function addressData(string $street): array
    {
        return [
            'Address' => $street,
            'City' => 'Amsterdam',
            'State' => 'NH',
            'PostalCode' => '1012 LG',
            'Country' => 'NL',
            'action_saveaddress' => '1',
        ];
    }

    private function setDefaults(Address $address): void
    {
        $member = Member::get()->byID($this->customer->ID);
        $member->DefaultShippingAddressID = $address->ID;
        $member->DefaultBillingAddressID = $address->ID;
        $member->write();
    }
}
