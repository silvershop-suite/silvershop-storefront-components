<%-- The order's number, where it stands in words, and when it was ordered. Scope: $SilverShopOrder. --%>
<header class="silvershop-order-head">
    <h1 class="silvershop-order-head__title" id="silvershop-order-title">$Title</h1>
    <p class="silvershop-order-head__state"><span class="silvershop-account-state silvershop-account-state--$Tone">$StateText</span></p>
    <% if $Placed %><dl class="silvershop-order-head__facts"><div><dt><%t SilverShop\Storefront.ConfirmationDate "Ordered on" %></dt><dd>$Placed</dd></div></dl><% end_if %>
</header>
