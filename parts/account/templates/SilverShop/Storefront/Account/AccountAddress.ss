<%-- One address: the address, its defaults, and changing, making it the default and removing it. Each is a form, so it
     works without script; removing asks first. Scope: the address, in the loop of $SilverShopAccount.Addresses. --%>
<p class="silvershop-account-address__lines">$Lines</p>
<% if $IsShipping || $IsBilling %>
    <ul class="silvershop-account-address__defaults" role="list">
        <% if $IsShipping %><li class="silvershop-account-address__default"><%t SilverShop\Storefront.AccountDefaultShipping "Default delivery address" %></li><% end_if %>
        <% if $IsBilling %><li class="silvershop-account-address__default"><%t SilverShop\Storefront.AccountDefaultBilling "Default billing address" %></li><% end_if %>
    </ul>
<% end_if %>
<div class="silvershop-account-address__actions">
    <a class="silvershop-ui-link" href="$EditLink"><%t SilverShop\Storefront.AccountChange "Change" %><span class="silvershop-ui-hidden-text">: $Summary</span></a>
    <% if not $IsShipping || not $IsBilling %>
        <form class="silvershop-account-address__form" method="post" action="$DefaultLink">
            <input type="hidden" name="$TokenName" value="$Token">
            <input type="hidden" name="AddressID" value="$ID">
            <% if not $IsShipping %><button class="silvershop-ui-link" type="submit" name="Use" value="shipping"><%t SilverShop\Storefront.AccountUseShipping "Use for delivery" %><span class="silvershop-ui-hidden-text">: $Summary</span></button><% end_if %>
            <% if not $IsBilling %><button class="silvershop-ui-link" type="submit" name="Use" value="billing"><%t SilverShop\Storefront.AccountUseBilling "Use for the bill" %><span class="silvershop-ui-hidden-text">: $Summary</span></button><% end_if %>
        </form>
    <% end_if %>
    <details class="silvershop-account-address__remove">
        <summary class="silvershop-ui-link"><%t SilverShop\Storefront.AccountRemove "Remove" %><span class="silvershop-ui-hidden-text">: $Summary</span></summary>
        <form class="silvershop-account-address__confirm" method="post" action="$RemoveLink">
            <p><%t SilverShop\Storefront.AccountRemoveQuestion "Remove this address? Orders already placed keep it." %></p>
            <input type="hidden" name="$TokenName" value="$Token">
            <input type="hidden" name="AddressID" value="$ID">
            <button class="silvershop-ui-button" type="submit"><%t SilverShop\Storefront.AccountRemoveConfirm "Yes, remove" %></button>
        </form>
    </details>
</div>
