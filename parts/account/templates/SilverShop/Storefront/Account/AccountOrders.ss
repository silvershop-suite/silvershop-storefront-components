<%-- All orders, newest first, ten to a page: reference, date, items, total, status, view. A table on wide screens,
     a block per order on narrow ones. Scope: $SilverShopAccount. --%>
<% include SilverShop/Storefront/Account/AccountPlace Place='above-orders' %>
<section class="silvershop-account-section" id="orders" aria-labelledby="silvershop-account-orders-title">
    <div class="silvershop-account-section__head">
        <div>
            <p class="silvershop-account__eyebrow"><%t SilverShop\Storefront.Orders "Orders" %></p>
            <h2 class="silvershop-account__title" id="silvershop-account-orders-title"><%t SilverShop\Page\AccountPage.PastOrders "Past Orders" %></h2>
        </div>
    </div>
    <% if $HasOrders %>
        <table class="silvershop-account-orders">
            <thead>
                <tr>
                    <th scope="col"><%t SilverShop\Model\Order.db_Reference "Reference" %></th>
                    <th scope="col"><%t SilverShop\Model\Order.Date "Date" %></th>
                    <th scope="col"><%t SilverShop\Model\Order.has_many_Items "Items" %></th>
                    <th scope="col"><%t SilverShop\Model\Order.Total "Total" %></th>
                    <th scope="col"><%t SilverShop\Model\Order.db_Status "Status" %></th>
                    <th scope="col"><span class="silvershop-ui-hidden-text"><%t SilverShop\Generic.Actions "Actions" %></span></th>
                </tr>
            </thead>
            <tbody>
                <% loop $Orders %>
                    <tr class="silvershop-account-orders__row">
                        <th class="silvershop-account-orders__reference" scope="row"><a href="$Link">$Reference</a></th>
                        <td class="silvershop-account-orders__date"><time datetime="$PlacedISO">$Placed</time></td>
                        <td class="silvershop-account-orders__items">$ItemCount</td>
                        <td class="silvershop-account-orders__total">$Total</td>
                        <td class="silvershop-account-orders__status"><span class="silvershop-account-status silvershop-account-status--$Tone">$StateText</span></td>
                        <td class="silvershop-account-orders__actions"><% if $PayLink %><a class="silvershop-account-orders__pay" href="$PayLink"><%t SilverShop\Storefront.AccountPay "Pay" %><span class="silvershop-ui-hidden-text">: $Reference</span></a> <% end_if %><a class="silvershop-account-orders__view" href="$Link"><%t SilverShop\Generic.View "View" %><span class="silvershop-ui-hidden-text">: $Reference</span> <% include SilverShop/Storefront/Icon Name='chevron-right' %></a></td>
                    </tr>
                <% end_loop %>
            </tbody>
        </table>
        <% include SilverShop/Storefront/Account/AccountPagination %>
    <% else %>
        <p class="silvershop-account__intro"><%t SilverShop\Storefront.AccountNoOrders "No orders yet." %></p>
    <% end_if %>
</section>
<% include SilverShop/Storefront/Account/AccountPlace Place='below-orders' %>
