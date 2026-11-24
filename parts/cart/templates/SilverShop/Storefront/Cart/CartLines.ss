<%-- The lines in the cart form. Scope: the order. --%>
<ul class="silvershop-cart-lines" role="list">
    <% loop $Items %><% if $ShowInTable %>
        <li class="silvershop-cart-line" data-silvershop-cart-line><% include SilverShop/Storefront/Cart/CartLine InForm=true %></li>
    <% end_if %><% end_loop %>
</ul>
