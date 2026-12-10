<%-- Products in a bundle. Arguments: Items (see ProductBundle.php), ShowPrice. --%>
<ul class="silvershop-product-bundle" role="list">
    <% loop $Items %>
        <li class="silvershop-product-bundle__item">
            <span class="silvershop-product-bundle__tile"><% if $Image %><img class="silvershop-product-bundle__image" src="$Image.FillMax(160,160).URL" alt="" width="160" height="160" loading="lazy"><% else %><% include SilverShop/Storefront/Icon Name='box' %><% end_if %></span>
            <span class="silvershop-product-bundle__text">
                <span class="silvershop-product-bundle__name"><% if $Quantity > 1 %>$Quantity &times; <% end_if %><a class="silvershop-product-bundle__link" href="$Link">$Title</a></span>
                <% if $Up.ShowPrice %><span class="silvershop-product-bundle__price">$Price.Nice</span><% end_if %>
            </span>
        </li>
    <% end_loop %>
</ul>
