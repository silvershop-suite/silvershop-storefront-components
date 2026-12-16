<%-- The address book: a card per address with its defaults, and core's form for a new one (or for the one being
     changed). Scope: $SilverShopAccount. --%>
<% if $Editing %>
    <p class="silvershop-account__back"><a class="silvershop-ui-link" href="$AddressesLink"><% include SilverShop/Storefront/Icon Name='chevron-left' %> <%t SilverShop\Storefront.AccountAllAddresses "All addresses" %></a></p>
    <p class="silvershop-account__intro"><%t SilverShop\Storefront.AccountEditIntro "Orders already placed keep the address they were placed with." %></p>
    <div class="silvershop-account-panel silvershop-account-address-form">$AddressForm</div>
<% else %>
    <% if $Addresses %>
        <ul class="silvershop-account-addresses" role="list">
            <% loop $Addresses %><li class="silvershop-account-address"><% include SilverShop/Storefront/Account/AccountAddress %></li><% end_loop %>
        </ul>
    <% else %>
        <p class="silvershop-account__intro"><%t SilverShop\Storefront.AccountNoAddresses "No addresses saved yet. A saved address can be chosen in the checkout." %></p>
    <% end_if %>
    <section class="silvershop-account-section silvershop-account-address-new" aria-labelledby="silvershop-account-address-new-title">
        <div class="silvershop-account-section__head">
            <div>
                <p class="silvershop-account__eyebrow"><%t SilverShop\Page\AccountPage_AddressBook.CreateNewTitle "Create New Address" %></p>
                <h2 class="silvershop-account__title" id="silvershop-account-address-new-title"><%t SilverShop\Storefront.AddAddress "Add a new address" %></h2>
            </div>
        </div>
        <div class="silvershop-account-panel silvershop-account-address-form">$AddressForm</div>
    </section>
<% end_if %>
