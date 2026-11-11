<%-- Storefront override of silvershop/core AccountPage_order.ss (single order
     detail). Reuses core's Order_Content / Order_Address / Order_Payments
     includes inside the design's order-detail layout, with the status timeline
     and a guarded invoice download (silvershop/invoicing). Owner: account (F). --%>
<div class="container">
    <% include SilverShop/Storefront/Includes/Breadcrumb %>
</div>

<div class="container account">

    <% include SilverShop\Includes\AccountNavigation %>

    <div class="silvershop-account silvershop-account--order">

        <% if $SessionMessage %>
            <p class="silvershop-message silvershop-message--$SessionMessageType">$SessionMessage</p>
        <% end_if %>

        <% if $Order %>
        <% with $Order %>
        <article class="panel order-detail" id="order-$ID" aria-labelledby="order-headline">
            <div class="order-detail__head">
                <div class="account-section__head">
                    <h1 class="silvershop-account__order-headline" id="order-headline">
                        <%t SilverShop\Model\Order.db_Reference 'Reference' %> $Reference
                        <span class="badge badge--status badge--status-$DisplayStatus">$StatusI18N</span>
                        <span>$Created.Nice</span>
                    </h1>
                    <div class="account-section__actions">
                        <a class="btn btn--ghost btn--sm" href="{$Top.Link}#orders"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-left"/></svg> <%t SilverShop\Storefront.BackToOrders 'All orders' %></a>
                        <% if $CustomerInvoices %>
                            <% loop $CustomerInvoices %>
                                <a class="btn btn--secondary btn--sm" href="$DocumentURL/pdf"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-file"/></svg> <%t SilverShop\Storefront.Invoice 'Invoice (PDF)' %></a>
                            <% end_loop %>
                        <% end_if %>
                    </div>
                </div>
                <% include SilverShop/Storefront/Includes/Account/OrderTimeline %>
            </div>

            <div class="order-detail__grid">
                <div class="order-detail__main">
                    <% include SilverShop\Model\Order_Content %>
                </div>
                <div class="order-detail__aside">
                    <% include SilverShop\Model\Order_Address %>
                    <% if $Payments %>
                        <% include SilverShop\Model\Order_Payments %>
                    <% end_if %>
                    <% if $Notes %>
                        <p class="small muted">$Notes</p>
                    <% end_if %>
                </div>
            </div>
        </article>
        <% end_with %>

        <div class="silvershop-account__form silvershop-account__form--order-actions">
            $ActionsForm
        </div>
        <% end_if %>

    </div>
</div>
