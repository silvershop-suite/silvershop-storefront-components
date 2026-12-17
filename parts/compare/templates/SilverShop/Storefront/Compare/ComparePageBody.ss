<%-- The compare page: products as columns, their features as rows. Works without the script; with it the page stays while
     something changes. Scope: the compare page. --%>
<div class="silvershop-ui silvershop-compare $SilverShopContainerClass" data-silvershop-compare-page>
    <% if $SilverShopCompare.Count %>
        <div class="silvershop-compare__main">
            <% include SilverShop/Storefront/Compare/CompareHead %>
            <% include SilverShop/Storefront/Compare/CompareTable %>
            <% include SilverShop/Storefront/Compare/CompareLegend %>
        </div>
        <% include SilverShop/Storefront/Compare/CompareBar %>
    <% else %>
        <% include SilverShop/Storefront/Compare/CompareEmpty %>
    <% end_if %>
</div>
