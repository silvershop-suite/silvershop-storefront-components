<%-- The table. The first column stays in view while the products scroll sideways. Scope: the compare page. --%>
<div class="silvershop-compare__scroll" role="region" aria-label="<%t SilverShop\Storefront.CompareTableLabel "Comparison table (scrolls sideways)" %>" tabindex="0" data-silvershop-compare-scroll>
    <table class="silvershop-compare__table">
        <% if $SilverShopCompare.DifferencesLabel %><caption class="silvershop-ui-hidden-text"><%t SilverShop\Storefront.CompareCaption "Comparison of {count} products. Rows that differ are marked." count=$SilverShopCompare.Count %></caption><% end_if %>
        <colgroup>
            <col class="silvershop-compare__label-column">
            <% loop $SilverShopCompare.Products %><col class="silvershop-compare__column"><% end_loop %>
            <% loop $SilverShopCompare.Slots %><col class="silvershop-compare__column"><% end_loop %>
        </colgroup>
        <thead>
            <tr class="silvershop-compare__products">
                <td class="silvershop-compare__cell silvershop-compare__cell--corner" rowspan="5"><strong class="silvershop-compare__number">$SilverShopCompare.Count</strong><% if $SilverShopCompare.Max %> <%t SilverShop\Storefront.OfNProducts "of {max} products" max=$SilverShopCompare.Max %><br><%t SilverShop\Storefront.CompareSlots "{count} slot left|{count} slots left" count=$SilverShopCompare.SlotsLeft %><% end_if %></td>
                <% loop $SilverShopCompare.Products %>
                    <th class="silvershop-compare__cell silvershop-compare__cell--product" scope="col"><% include SilverShop/Storefront/Compare/CompareProduct %></th>
                <% end_loop %>
                <% loop $SilverShopCompare.Slots %>
                    <td class="silvershop-compare__cell silvershop-compare__cell--product"><% if $IsFirst %><a class="silvershop-compare__slot" href="$SilverShopCompare.ShopLink"><% include SilverShop/Storefront/Icon Name='plus' %><span><%t SilverShop\Storefront.AddAProduct "Add a product" %></span><small><%t SilverShop\Storefront.CompareSlots "{count} slot left|{count} slots left" count=$SilverShopCompare.SlotsLeft %></small></a><% end_if %></td>
                <% end_loop %>
            </tr>
            <%-- A row for each, so they stay side by side whatever the length of a name or price --%>
            <tr>
                <% loop $SilverShopCompare.Products %><td class="silvershop-compare__cell silvershop-compare__cell--line"><% if $SilverShopRating %><p class="silvershop-compare-product__rating"><% include SilverShop/Storefront/ReviewStars Rating=$SilverShopRating, Compact=true, ShowValue=true %></p><% end_if %></td><% end_loop %>
                <% loop $SilverShopCompare.Slots %><td class="silvershop-compare__cell silvershop-compare__cell--line"></td><% end_loop %>
            </tr>
            <tr>
                <% loop $SilverShopCompare.Products %><td class="silvershop-compare__cell silvershop-compare__cell--line"><% include SilverShop/Storefront/Compare/ComparePrice %></td><% end_loop %>
                <% loop $SilverShopCompare.Slots %><td class="silvershop-compare__cell silvershop-compare__cell--line"></td><% end_loop %>
            </tr>
            <tr>
                <% loop $SilverShopCompare.Products %><td class="silvershop-compare__cell silvershop-compare__cell--line"><% if $SilverShopCompareStatus %><p class="silvershop-compare-product__status silvershop-compare-product__status--$SilverShopCompareStatus.Type">$SilverShopCompareStatus.Label</p><% end_if %></td><% end_loop %>
                <% loop $SilverShopCompare.Slots %><td class="silvershop-compare__cell silvershop-compare__cell--line"></td><% end_loop %>
            </tr>
            <tr>
                <% loop $SilverShopCompare.Products %><td class="silvershop-compare__cell silvershop-compare__cell--line silvershop-compare__cell--last"><% include SilverShop/Storefront/Compare/CompareAction %></td><% end_loop %>
                <% loop $SilverShopCompare.Slots %><td class="silvershop-compare__cell silvershop-compare__cell--line silvershop-compare__cell--last"></td><% end_loop %>
            </tr>
        </thead>
        <% loop $SilverShopCompare.Groups %>
            <tbody class="silvershop-compare__group<% if $IsSame %> silvershop-compare__group--same<% end_if %>">
                <tr>
                    <th class="silvershop-compare__cell silvershop-compare__cell--group" scope="rowgroup"><button class="silvershop-compare__group-button" type="button" aria-expanded="true" data-silvershop-compare-key="group-$ID">$Title<% if $Note %> <span class="silvershop-compare__note">$Note</span><% end_if %> <% include SilverShop/Storefront/Icon Name='chevron-down' %></button></th>
                    <td class="silvershop-compare__cell silvershop-compare__cell--group" colspan="$SilverShopCompare.Columns"></td>
                </tr>
                <% loop $Rows %>
                    <tr class="silvershop-compare__row<% if $IsSame %> silvershop-compare__row--same<% else %> silvershop-compare__row--differs<% end_if %>">
                        <th class="silvershop-compare__cell silvershop-compare__cell--label" scope="row">$Title<% if not $IsSame %><span class="silvershop-ui-hidden-text"> (<%t SilverShop\Storefront.CompareRowDiffers "differs" %>)</span><% end_if %></th>
                        <% loop $Cells %><td class="silvershop-compare__cell"><% include SilverShop/Storefront/Compare/CompareValue %></td><% end_loop %>
                        <% loop $SilverShopCompare.Slots %><td class="silvershop-compare__cell"></td><% end_loop %>
                    </tr>
                <% end_loop %>
            </tbody>
        <% end_loop %>
        <tfoot>
            <tr>
                <th class="silvershop-compare__cell silvershop-compare__cell--label silvershop-compare__cell--foot" scope="row"><%t SilverShop\Storefront.Price "Price" %></th>
                <% loop $SilverShopCompare.Products %>
                    <td class="silvershop-compare__cell silvershop-compare__cell--foot">
                        <% include SilverShop/Storefront/Compare/ComparePrice %>
                        <% include SilverShop/Storefront/Compare/CompareAction %>
                    </td>
                <% end_loop %>
                <% loop $SilverShopCompare.Slots %><td class="silvershop-compare__cell silvershop-compare__cell--foot"></td><% end_loop %>
            </tr>
        </tfoot>
    </table>
</div>
