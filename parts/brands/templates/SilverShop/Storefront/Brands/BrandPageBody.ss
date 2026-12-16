<%-- One brand: its picture, logo, name and text, then its products as the category part's list. Scope: the brands page, with
     the brand the module found. --%>
<% if $SilverShopBrand %>
<div class="silvershop-ui silvershop-brand $SilverShopContainerClass">
    <% with $SilverShopBrand %><% include SilverShop/Storefront/Brands/BrandHead %><% end_with %>
    <% if $SilverShopBrand.List.Total %>
        <% include SilverShop/Storefront/Category/CategoryProducts SilverShopCategory=$SilverShopBrand.List %>
        <% if not $SilverShopBrand.List.Products %><% include SilverShop/Storefront/Category/CategoryEmpty SilverShopCategory=$SilverShopBrand.List %><% end_if %>
    <% else %>
        <p class="silvershop-brands__none"><%t SilverShop\Brands\BrandsPage.NoProducts "No products in this brand yet." %></p>
    <% end_if %>
</div>
<% end_if %>
