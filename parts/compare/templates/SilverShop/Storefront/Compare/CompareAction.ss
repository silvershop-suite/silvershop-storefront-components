<%-- "Add to cart" for a product with nothing to choose, else the way to its page; nothing when it can't be bought. In a narrow
     column only the icon is seen. Argument: IsSmall (always only the icon). Scope: a product. --%>
<% if $SilverShopCard.Action == 'add' %>
    <form class="silvershop-compare-action<% if $IsSmall %> silvershop-compare-action--small<% end_if %>" method="post" action="$addLink" data-silvershop-cart-add="$Title.ATT">
        <button class="silvershop-ui-button<% if not $IsSmall %> silvershop-ui-button--primary<% end_if %> silvershop-compare-action__button" type="submit"><% include SilverShop/Storefront/Icon Name='cart' %><span class="silvershop-compare-action__text"><%t SilverShop\Storefront.AddToCart "Add to cart" %></span><span class="silvershop-ui-hidden-text">: $Title</span></button>
    </form>
<% else_if $SilverShopCard.Action == 'choose' %>
    <div class="silvershop-compare-action<% if $IsSmall %> silvershop-compare-action--small<% end_if %>">
        <a class="silvershop-ui-button silvershop-compare-action__button" href="$Link"><span class="silvershop-compare-action__text"><%t SilverShop\Storefront.ChooseOptions "Choose options" %></span><span class="silvershop-ui-hidden-text">: $Title</span><% include SilverShop/Storefront/Icon Name='arrow-right' %></a>
    </div>
<% end_if %>
