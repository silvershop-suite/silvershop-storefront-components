<%-- "Add to cart" for a product with nothing to choose, else the way to its page; nothing when it can't be bought. The form
     posts to core's own link and works without a script; with the cart part the side cart opens. Scope: a product. --%>
<% if $SilverShopCard.Action == 'add' %>
    <form class="silvershop-card__form" method="post" action="$addLink" data-silvershop-cart-add="$Title.ATT">
        <button class="silvershop-ui-button silvershop-ui-button--primary silvershop-ui-button--block silvershop-card__button" type="submit"><%t SilverShop\Storefront.AddToCart "Add to cart" %><span class="silvershop-ui-hidden-text">: $Title</span></button>
    </form>
<% else_if $SilverShopCard.Action == 'choose' %>
    <a class="silvershop-ui-button silvershop-ui-button--block silvershop-card__button" href="$Link"><%t SilverShop\Storefront.ChooseOptions "Choose options" %><span class="silvershop-ui-hidden-text">: $Title</span></a>
<% end_if %>
