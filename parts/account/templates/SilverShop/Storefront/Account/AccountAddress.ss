<%-- One address card: its defaults, the name, the address, then making it the default, changing and removing it.
     Each is a form, so it works without script; removing asks first. Scope: the address, in the loop of
     $SilverShopAccount.Addresses. --%>
<div class="silvershop-account-address__tags">
    <% if $IsShipping %><span class="silvershop-account-address__tag silvershop-account-address__tag--shipping"><%t SilverShop\Storefront.AccountDefaultShipping "Default Shipping Address" %></span><% end_if %>
    <% if $IsBilling %><span class="silvershop-account-address__tag silvershop-account-address__tag--billing"><%t SilverShop\Storefront.AccountDefaultBilling "Default Billing Address" %></span><% end_if %>
</div>
<% if $Name %><h3 class="silvershop-account-address__label"><% include SilverShop/Storefront/Icon Name='map-pin' %> $Name</h3><% end_if %>
<p class="silvershop-account-address__lines">$Lines</p>
<div class="silvershop-account-address__actions">
    <% if not $IsShipping || not $IsBilling %>
        <form class="silvershop-account-address__form" method="post" action="$DefaultLink">
            <input type="hidden" name="$TokenName" value="$Token">
            <input type="hidden" name="AddressID" value="$ID">
            <% if not $IsShipping %><button class="silvershop-account-address__button" type="submit" name="Use" value="shipping"><%t SilverShop\Storefront.AccountUseShipping "Make Default Shipping" %><span class="silvershop-ui-hidden-text">: $Summary</span></button><% end_if %>
            <% if not $IsBilling %><button class="silvershop-account-address__button" type="submit" name="Use" value="billing"><%t SilverShop\Storefront.AccountUseBilling "Make Default Billing" %><span class="silvershop-ui-hidden-text">: $Summary</span></button><% end_if %>
        </form>
    <% end_if %>
    <a class="silvershop-account-address__icon silvershop-account-address__edit" href="$EditLink" title="<%t SilverShop\Storefront.AccountChange "Change" %>"><% include SilverShop/Storefront/Icon Name='edit' %><span class="silvershop-ui-hidden-text"><%t SilverShop\Storefront.AccountChange "Change" %>: $Summary</span></a>
    <details class="silvershop-account-address__remove">
        <summary class="silvershop-account-address__icon silvershop-account-address__remove-toggle" title="<%t SilverShop\Storefront.AccountRemove "Remove" %>"><% include SilverShop/Storefront/Icon Name='trash' %><span class="silvershop-ui-hidden-text"><%t SilverShop\Storefront.AccountRemove "Remove" %>: $Summary</span></summary>
        <form class="silvershop-account-address__confirm" method="post" action="$RemoveLink">
            <p><%t SilverShop\Storefront.AccountRemoveQuestion "Remove this address? Orders already placed keep it." %></p>
            <input type="hidden" name="$TokenName" value="$Token">
            <input type="hidden" name="AddressID" value="$ID">
            <button class="silvershop-ui-button" type="submit"><%t SilverShop\Storefront.AccountRemoveConfirm "Yes, remove" %></button>
        </form>
    </details>
</div>
