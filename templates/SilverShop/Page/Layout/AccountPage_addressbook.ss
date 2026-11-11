<%-- Storefront override of silvershop/core AccountPage_addressbook.ss.
     Address book as a card grid (reusing core's Address include for each body)
     with default shipping/billing tags + actions, then the core CreateAddressForm.
     Owner: account (F). --%>
<div class="container">
    <% include SilverShop/Storefront/Includes/Breadcrumb %>
</div>

<div class="container account">

    <% include SilverShop\Includes\AccountNavigation %>

    <div class="silvershop-account silvershop-account--address-book">

        <section class="account-section" id="addresses" aria-labelledby="addresses-title">
            <div class="account-section__head">
                <div><span class="eyebrow"><%t SilverShop\Page\AccountPage_AddressBook.Title 'Address Book' %></span><h1 class="silvershop-account__title" id="addresses-title"><%t SilverShop\Page\AccountPage.AddressBook 'Address Book' %></h1></div>
            </div>

            <% if $CurrentMember.AddressBook %>
                <div class="address-grid">
                    <% loop $CurrentMember.AddressBook %>
                        <div class="silvershop-address-panel $EvenOdd">
                            <div class="silvershop-address-panel__tags">
                                <% if $ID == $CurrentMember.DefaultShippingAddressID %>
                                    <span class="silvershop-address-panel__tag silvershop-address-panel__tag--shipping"><%t SilverShop\Page\AccountPage_AddressBook.DefaultShippingAddress 'Default Shipping Address' %></span>
                                <% end_if %>
                                <% if $ID == $CurrentMember.DefaultBillingAddressID %>
                                    <span class="silvershop-address-panel__tag silvershop-address-panel__tag--billing"><%t SilverShop\Page\AccountPage_AddressBook.DefaultBillingAddress 'Default Billing Address' %></span>
                                <% end_if %>
                            </div>
                            <h2 class="silvershop-address-panel__label">
                                <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-map-pin"/></svg>
                                <% if $Company %>$Company<% else_if $Name %>$Name<% else %><%t SilverShop\Model\Address.SINGULARNAME 'Address' %><% end_if %>
                            </h2>
                            <address class="silvershop-address-panel__body"><% include SilverShop\Model\Address %></address>
                            <div class="silvershop-address-panel__footer">
                                <% if $ID != $CurrentMember.DefaultShippingAddressID %>
                                    <a class="silvershop-address-panel__btn" title="<%t SilverShop\Page\AccountPage_AddressBook.MakeDefaultShippingTitle 'Make this my default shipping address' %>" href="$Top.SetDefaultShippingLink($ID)"><%t SilverShop\Page\AccountPage_AddressBook.MakeDefaultShipping 'Make Default Shipping' %></a>
                                <% end_if %>
                                <% if $ID != $CurrentMember.DefaultBillingAddressID %>
                                    <a class="silvershop-address-panel__btn" title="<%t SilverShop\Page\AccountPage_AddressBook.MakeDefaultBillingTitle 'Make this my default billing address' %>" href="$Top.SetDefaultBillingLink($ID)"><%t SilverShop\Page\AccountPage_AddressBook.MakeDefaultBilling 'Make Default Billing' %></a>
                                <% end_if %>
                                <a class="icon-btn silvershop-address-panel__remove" href="$Top.DeleteAddressLink($ID)" title="<%t SilverShop\Page\AccountPage_AddressBook.DeleteAddress 'Delete this address' %>" aria-label="<%t SilverShop\Page\AccountPage_AddressBook.DeleteAddress 'Delete this address' %>">
                                    <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-trash"/></svg>
                                </a>
                            </div>
                        </div>
                    <% end_loop %>
                </div>
            <% else %>
                <p class="silvershop-message silvershop-message--warning"><%t SilverShop\Page\AccountPage_AddressBook.NoAddress 'No addresses found.' %></p>
            <% end_if %>
        </section>

        <section class="account-section" id="add-address" aria-labelledby="add-address-title">
            <div class="account-section__head">
                <div><span class="eyebrow"><%t SilverShop\Page\AccountPage_AddressBook.CreateNewTitle 'Create New Address' %></span><h2 class="silvershop-account__title" id="add-address-title"><%t SilverShop\Storefront.AddAddress 'Add a new address' %></h2></div>
            </div>
            <div class="panel silvershop-account__form silvershop-account__form--address">
                $CreateAddressForm
            </div>
        </section>

    </div>
</div>
