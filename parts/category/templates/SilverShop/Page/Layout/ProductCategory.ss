<%-- Category page. The parts live in SilverShop/Storefront/Category, the product card in SilverShop/Storefront/Card and the
     filters (with silvershop-suite/search) in SilverShop/Storefront/Search; a site overrides the one it wants to change. --%>
<div class="silvershop-ui silvershop-category $SilverShopContainerClass">
    <% include SilverShop/Storefront/Category/CategoryHead %>
    <% include SilverShop/Storefront/Category/CategorySubcategories %>
    <% include SilverShop/Storefront/Category/CategoryListing %>
</div>
$ElementalArea
