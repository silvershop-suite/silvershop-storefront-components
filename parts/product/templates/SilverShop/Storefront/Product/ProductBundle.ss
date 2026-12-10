<%-- What is in a bundle (silvershop-suite/product-bundles), and what its choices look like: choosing is done in the form. Scope:
     the product page. --%>
<% with $SilverShopProductBundle %>
    <% if $Contents || $Choices %>
        <section class="silvershop-product-section" aria-labelledby="silvershop-product-bundle">
            <h2 class="silvershop-product-section__title" id="silvershop-product-bundle"><%t SilverShop\Storefront.BundleContents "What's in this bundle" %></h2>
            <% if $Contents %><% include SilverShop/Storefront/Product/ProductBundleItems Items=$Contents, ShowPrice=1 %><% end_if %>
            <% loop $Choices %>
                <h3 class="silvershop-product-bundle__title">$Title<% if $Hint %> <span class="silvershop-product-bundle__hint">$Hint</span><% end_if %></h3>
                <% include SilverShop/Storefront/Product/ProductBundleItems Items=$Items %>
            <% end_loop %>
        </section>
    <% end_if %>
<% end_with %>
