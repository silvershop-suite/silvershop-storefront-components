<%-- One order in the list: its number (the link to it), what is in it, when it was ordered, where it stands and the total.
     Scope: the order's row. --%>
<h3 class="silvershop-account-order__title"><a class="silvershop-account-order__link" href="$Link"><%t SilverShop\Storefront.OrderTitle "Order {number}" number=$Reference %></a></h3>
<% if $Summary %><p class="silvershop-account-order__summary">$Summary</p><% end_if %>
<dl class="silvershop-account-order__facts">
    <div><dt><%t SilverShop\Storefront.ConfirmationDate "Ordered on" %></dt><dd><time datetime="$PlacedISO">$Placed</time></dd></div>
    <div><dt><%t SilverShop\Storefront.AccountState "Status" %></dt><dd><span class="silvershop-account-state silvershop-account-state--$Tone">$StateText</span></dd></div>
    <div><dt><%t SilverShop\Storefront.AccountTotal "Total" %></dt><dd>$Total</dd></div>
</dl>
<% if $PayLink %><p class="silvershop-account-order__pay"><a class="silvershop-ui-button silvershop-ui-button--primary" href="$PayLink"><%t SilverShop\Storefront.AccountPay "Pay" %><span class="silvershop-ui-hidden-text"> <%t SilverShop\Storefront.OrderTitle "Order {number}" number=$Reference %></span></a></p><% end_if %>
