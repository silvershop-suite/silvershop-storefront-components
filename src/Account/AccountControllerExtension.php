<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Account;

use SilverShop\Forms\OrderActionsForm;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\Page\AccountPageController;
use SilverShop\StorefrontComponents\Checkout\CheckoutPart;
use SilverShop\StorefrontComponents\Form\UnsavedHiddenField;
use SilverShop\StorefrontComponents\View\Blocks;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Middleware\HTTPCacheControlMiddleware;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\ConfirmedPasswordField;
use SilverStripe\Forms\Form;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\Security\Member;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\Requirements;

/**
 * The account page with the part on: `$SilverShopAccount` for the templates, the pages of modules inside the same
 * frame, and what core lacks for an address book (changing an address, removing one with the default moving along).
 * Core keeps deciding which orders are the customer's, and keeps paying, cancelling and saving.
 *
 * @extends Extension<AccountPageController&static>
 */
class AccountControllerExtension extends Extension
{
    private const MODULE = 'silvershop-suite/storefront-components:';

    /**
     * The field of the address form with the address it replaces.
     */
    public const REPLACES = 'ReplacesAddressID';

    private static array $allowed_actions = [
        'editaddress',
        'removeaddress',
        'defaultaddress',
    ];

    private ?AccountView $view = null;

    public function SilverShopAccount(): AccountView
    {
        return $this->view ??= AccountView::create($this->getOwner());
    }

    public function onAfterInit(): void
    {
        $owner = $this->getOwner();
        if (!AccountPart::isEnabled()) {
            return;
        }
        // One customer's orders and details: never kept by the browser or a cache, so the back button shows nothing
        // after logging out.
        HTTPCacheControlMiddleware::singleton()->disableCache(true);
        if ($owner->redirectedTo()) {
            return;
        }
        self::requirements();
    }

    /**
     * The part's stylesheet and the checkout's script, for the account and for a guest's order page.
     */
    public static function requirements(): void
    {
        $config = AccountPart::config();
        if ($config->get('css')) {
            Requirements::css(self::MODULE . 'parts/base/client/base.css');
            // The order lines, details, payment methods and forms look like the checkout's.
            if (CheckoutPart::config()->get('css')) {
                Requirements::css(self::MODULE . 'parts/checkout/client/checkout.css');
            }
            Requirements::css(self::MODULE . 'parts/account/client/account.css');
        }
        if ($config->get('js') && CheckoutPart::config()->get('js')) {
            // Sends a form once and takes the focus to what is wrong, as in the checkout.
            Requirements::javascript(self::MODULE . 'parts/checkout/client/checkout.js', ['type' => 'module']);
        }
    }

    /**
     * The page's own title for the browser, and a module's page inside the frame. Done here, as the confirmation part
     * does: in afterCallActionHandler the first extension with an answer wins.
     *
     * @return array<string, mixed>|HTTPResponse|DBHTMLText|null
     */
    public function beforeCallActionHandler(HTTPRequest $request, string $action): array|HTTPResponse|DBHTMLText|null
    {
        $owner = $this->getOwner();
        if (!AccountPart::isEnabled() || !Security::getCurrentUser()) {
            return null;
        }
        $view = $this->SilverShopAccount();
        if ($action === 'order') {
            $result = $owner->order($request);
            $order = is_array($result) ? $result['Order'] ?? null : null;
            if (!$order instanceof Order) {
                return $result;
            }
            $view->setOrder($order);

            return array_merge($result, ['Title' => $view->Title()]);
        }
        if (in_array($action, ['addressbook', 'editaddress', 'editprofile'], true)) {
            $result = match ($action) {
                'addressbook' => $owner->addressbook(),
                'editprofile' => $owner->editprofile(),
                default => $this->editaddress($request),
            };

            return array_merge($result, ['Title' => $view->Title()]);
        }

        $item = AccountView::menuItems($owner)[$action] ?? null;
        $template = (string) ($item['template'] ?? '');
        if (!$item || ($item['action'] ?? $action) !== $action || $template === '' || !Blocks::isTemplate($template)) {
            return null;
        }
        $result = $owner->$action($request);
        if (!is_array($result)) {
            // A complete page of its own: left alone.
            return $result;
        }
        // The page's heading and the line above it may differ from the menu's words (`heading`, `eyebrow`).
        $title = isset($item['heading']) ? AccountView::itemTitle($action, ['title' => $item['heading']])
            : AccountView::itemTitle($action, $item);
        $eyebrow = isset($item['eyebrow']) ? AccountView::itemTitle($action, ['title' => $item['eyebrow']]) : '';
        $view->setModule($title, $owner->customise($result)->renderWith($template), $eyebrow);

        return $owner->getViewer('module')->process($owner->customise(array_merge($result, ['Title' => $title])));
    }

    /**
     * Change an address: core's address form, filled in with it. Saving makes a new address that takes its place.
     *
     * @return array<string, mixed>
     */
    public function editaddress(HTTPRequest $request): array
    {
        $member = Security::getCurrentUser();
        $address = $member instanceof Member && AccountPart::isEnabled()
            ? AccountAddresses::find($member, (int) $request->param('ID'))
            : null;
        $this->SilverShopAccount()->setEditing($address ?? $this->fail(404));

        return [];
    }

    /**
     * Remove an address from the address book, sent as a form. Orders keep it.
     */
    public function removeaddress(HTTPRequest $request): HTTPResponse
    {
        $address = $this->postedAddress($request);
        $member = Security::getCurrentUser();
        if ($member instanceof Member) {
            AccountAddresses::retire($member, $address);
            AccountMessage::set(_t('SilverShop\\Storefront.AccountAddressRemoved', 'The address has been removed.'));
        }

        return $this->getOwner()->redirect($this->getOwner()->Link('addressbook'));
    }

    /**
     * Make an address the default for delivery or for the bill, sent as a form.
     */
    public function defaultaddress(HTTPRequest $request): HTTPResponse
    {
        $address = $this->postedAddress($request);
        $member = Security::getCurrentUser();
        $field = $request->postVar('Use') === 'billing' ? AccountAddresses::BILLING : AccountAddresses::SHIPPING;
        if ($member instanceof Member) {
            AccountAddresses::makeDefault($member, $address, $field);
            AccountMessage::set($field === AccountAddresses::BILLING
                ? _t('SilverShop\\Storefront.AccountBillingDefault', 'This is now your billing address.')
                : _t('SilverShop\\Storefront.AccountShippingDefault', 'This is now your delivery address.'));
        }

        return $this->getOwner()->redirect($this->getOwner()->Link('addressbook'));
    }

    /**
     * Core's address form as the part shows it: with the address it replaces while changing one.
     */
    public function updateCreateAddressForm(Form $form): void
    {
        if (!AccountPart::isEnabled()) {
            return;
        }
        $form->Fields()->push(UnsavedHiddenField::create(self::REPLACES));
        $editing = $this->SilverShopAccount()->Editing();
        $save = $form->Actions()->fieldByName('action_saveaddress');
        $save?->setTitle(_t('SilverShop\\Storefront.AccountSaveAddress', 'Save address'));
        if ($editing instanceof Address) {
            // After a refused attempt the form keeps what was sent.
            if (!$form->getSessionData()) {
                $form->loadDataFrom($editing);
            }
            $form->Fields()->dataFieldByName(self::REPLACES)?->setValue((int) $editing->ID);
        }
        foreach (['FirstName' => 'given-name', 'Surname' => 'family-name', 'Phone' => 'tel'] as $name => $token) {
            $form->Fields()->dataFieldByName($name)?->setAttribute('autocomplete', $token);
        }
    }

    /**
     * A changed address: the new one takes the old one's place, also as a default.
     *
     * @param array<string, mixed> $data
     */
    public function updateCreateAddressFormResponse(Form $form, array $data, mixed &$response): void
    {
        $member = Security::getCurrentUser();
        if (!AccountPart::isEnabled() || !$member instanceof Member) {
            return;
        }
        $old = AccountAddresses::find($member, (int) ($data[self::REPLACES] ?? 0));
        $new = $member->AddressBook()->sort('ID', 'DESC')->first();
        $isChanged = $old && $new instanceof Address && (int) $new->ID !== (int) $old->ID;
        if ($isChanged) {
            AccountAddresses::retire($member, $old, $new);
        }
        // Shown at the top: the form folds away once there are addresses.
        $form->clearMessage();
        AccountMessage::set($isChanged
            ? _t('SilverShop\\Storefront.AccountAddressChanged', 'The address has been changed.')
            : _t('SilverShop\\Storefront.AccountAddressSaved', 'The address has been saved.'));
        $owner = $this->getOwner();
        $owner->getResponse()->removeHeader('Location');
        $response = $owner->redirect($owner->Link('addressbook'));
    }

    /**
     * Core's password form, with the part's words, and with its fields like those of the details form beside it: with
     * the site's own field template the two would not line up.
     */
    public function updateChangePasswordForm(Form $form): void
    {
        if (!AccountPart::isEnabled()) {
            return;
        }
        $form->Actions()->first()?->setTitle(_t('SilverShop\\Storefront.AccountChangePassword', 'Change password'));
        foreach ($form->Fields()->dataFields() as $field) {
            if ($field instanceof ConfirmedPasswordField) {
                $field->setFieldHolderTemplate(AccountFormExtension::FIELD_TEMPLATE);
                foreach ($field->getChildren()->dataFields() as $child) {
                    $child->setFieldHolderTemplate(AccountFormExtension::FIELD_TEMPLATE);
                }
            }
        }
    }

    /**
     * Core cancels the order (it checks whether that is still possible), but its message is lost and it may send the
     * customer to the thank-you page of order-confirmation. Back to the order in the account instead, with a message.
     * The form's controller is asked first, so this answers core's cancel button on the account page.
     *
     * @param array<string, mixed> $data
     */
    public function docancel(array $data, Form $form): ?HTTPResponse
    {
        $owner = $this->getOwner();
        $order = $owner->orderfromid();
        $before = $order instanceof Order ? (string) $order->Status : '';
        if ($form instanceof OrderActionsForm) {
            $form->docancel($data, $form);
        }
        if (!AccountPart::isEnabled() || !$order instanceof Order) {
            return $owner->getResponse();
        }

        $now = (string) Order::get()->byID($order->ID)?->Status;
        AccountMessage::set(
            $now !== $before && in_array($now, ['MemberCancelled', 'AdminCancelled'], true)
                ? _t('SilverShop\\Storefront.OrderCancelledNow', 'The order has been cancelled.')
                : _t('SilverShop\\Storefront.OrderNotCancelled', 'This order can no longer be cancelled.'),
            $now !== $before ? 'good' : 'bad'
        );
        $owner->getResponse()->removeHeader('Location');

        return $owner->redirect($owner->Link('order/' . (int) $order->ID));
    }

    /**
     * The customer's own address from a form that was sent with the page's security token.
     */
    private function postedAddress(HTTPRequest $request): Address
    {
        $member = Security::getCurrentUser();
        if (!AccountPart::isEnabled() || !$request->isPOST() || !$member instanceof Member) {
            $this->fail(404);
        }
        if (!SecurityToken::inst()->checkRequest($request)) {
            $this->fail(400);
        }

        return AccountAddresses::find($member, (int) $request->postVar('AddressID')) ?? $this->fail(404);
    }

    /**
     * Core answers with an exception: nothing after this runs.
     */
    private function fail(int $code): never
    {
        $this->getOwner()->httpError($code);
    }
}
