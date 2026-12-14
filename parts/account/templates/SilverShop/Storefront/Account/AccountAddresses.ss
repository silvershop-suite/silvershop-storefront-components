<%-- The address book: the addresses with their defaults, and core's form for a new one (or for the one being changed).
     Scope: $SilverShopAccount. --%>
<% if $Editing %>
    <p class="silvershop-account__back"><a class="silvershop-ui-link" href="$AddressesLink"><% include SilverShop/Storefront/Icon Name='chevron-left' %> <%t SilverShop\Storefront.AccountAllAddresses "All addresses" %></a></p>
    <p class="silvershop-account__intro"><%t SilverShop\Storefront.AccountEditIntro "Orders already placed keep the address they were placed with." %></p>
    <div class="silvershop-account-address-form">$AddressForm</div>
<% else_if $Addresses %>
    <ul class="silvershop-account-addresses" role="list">
        <% loop $Addresses %><li class="silvershop-account-address"><% include SilverShop/Storefront/Account/AccountAddress %></li><% end_loop %>
    </ul>
    <details class="silvershop-account-address-new"<% if $AddressFormIsOpen %> open<% end_if %>>
        <summary class="silvershop-ui-button silvershop-account-address-new__toggle"><%t SilverShop\Storefront.AddAddress "Add a new address" %></summary>
        <div class="silvershop-account-address-form">$AddressForm</div>
    </details>
<% else %>
    <p class="silvershop-account__intro"><%t SilverShop\Storefront.AccountNoAddresses "No addresses saved yet. A saved address can be chosen in the checkout." %></p>
    <section class="silvershop-account-address-new" aria-labelledby="silvershop-account-address-new-title">
        <h2 class="silvershop-account__subtitle" id="silvershop-account-address-new-title"><%t SilverShop\Storefront.AddAddress "Add a new address" %></h2>
        <div class="silvershop-account-address-form">$AddressForm</div>
    </section>
<% end_if %>
