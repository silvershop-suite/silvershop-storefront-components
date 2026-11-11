<%-- Storefront override of silvershop/core OrderHistory.ss.
     Order history list, styled to the approved design (responsive grid rows +
     status badges). Scope: a Member (loops $PastOrders). Status classes use the
     real SilverShop Order.Status values; the account CSS maps them. Owner: account (F). --%>
<table class="silvershop-order-history">
    <thead class="silvershop-order-history__head">
        <tr class="silvershop-order-history__row silvershop-order-history__row--head">
            <th class="silvershop-order-history__cell silvershop-order-history__cell--reference" scope="col"><%t SilverShop\Model\Order.db_Reference 'Reference' %></th>
            <th class="silvershop-order-history__cell silvershop-order-history__cell--date" scope="col"><%t SilverShop\Model\Order.Date 'Date' %></th>
            <th class="silvershop-order-history__cell silvershop-order-history__cell--items" scope="col"><%t SilverShop\Model\Order.has_many_Items 'Items' %></th>
            <th class="silvershop-order-history__cell silvershop-order-history__cell--total" scope="col"><%t SilverShop\Model\Order.Total 'Total' %></th>
            <th class="silvershop-order-history__cell silvershop-order-history__cell--status" scope="col"><%t SilverShop\Model\Order.db_Status 'Status' %></th>
            <th class="silvershop-order-history__cell silvershop-order-history__cell--actions" scope="col"><span class="visually-hidden"><%t SilverShop\Generic.Actions 'Actions' %></span></th>
        </tr>
    </thead>
    <tbody class="silvershop-order-history__body">
        <% loop $PastOrders %>
        <tr class="silvershop-order-history__row silvershop-order-history__row--$Status">
            <td class="silvershop-order-history__cell silvershop-order-history__cell--reference"><a href="$Link">$Reference</a></td>
            <td class="silvershop-order-history__cell silvershop-order-history__cell--date">$Created.Nice</td>
            <td class="silvershop-order-history__cell silvershop-order-history__cell--items">$Items.Quantity</td>
            <td class="silvershop-order-history__cell silvershop-order-history__cell--total">$Total.Nice</td>
            <td class="silvershop-order-history__cell silvershop-order-history__cell--status"><span class="badge badge--status badge--status-$DisplayStatus">$StatusI18N</span></td>
            <td class="silvershop-order-history__cell silvershop-order-history__cell--actions">
                <a class="btn btn--ghost btn--sm silvershop-order-history__view" href="$Link"><%t SilverShop\Generic.View 'View' %> <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-right"/></svg></a>
            </td>
        </tr>
        <% end_loop %>
    </tbody>
</table>
