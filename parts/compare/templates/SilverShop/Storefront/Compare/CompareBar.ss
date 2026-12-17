<%-- The products once more, small, at the top of the window while their own heads are out of view; the script shows it and
     keeps its columns above those of the table. Scope: the compare page. --%>
<div class="silvershop-compare-bar" data-silvershop-compare-bar>
    <div class="silvershop-compare-bar__inner">
        <p class="silvershop-compare-bar__label"><strong class="silvershop-compare-bar__count">$SilverShopCompare.ProductsLabel</strong> <%t SilverShop\Storefront.Compare "Compare" %></p>
        <ul class="silvershop-compare-bar__list" role="list">
            <% loop $SilverShopCompare.Products %>
                <li class="silvershop-compare-bar__item">
                    <% include SilverShop/Storefront/Compare/CompareImage Width=72 %>
                    <div class="silvershop-compare-bar__text">
                        <a class="silvershop-compare-bar__title" href="$Link">$Title</a>
                        <% include SilverShop/Storefront/Compare/ComparePrice %>
                    </div>
                    <% include SilverShop/Storefront/Compare/CompareAction IsSmall=true %>
                </li>
            <% end_loop %>
            <% loop $SilverShopCompare.Slots %><li class="silvershop-compare-bar__item silvershop-compare-bar__item--slot"><%t SilverShop\Storefront.CompareOpenSlot "Open slot" %></li><% end_loop %>
        </ul>
    </div>
</div>
