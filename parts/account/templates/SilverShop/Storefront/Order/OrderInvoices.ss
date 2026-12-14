<%-- The order's invoices and credit notes (silvershop-suite/invoicing), with the guest's token in the link where the module
     gives one. Scope: the page, with $Order. --%>
<% with $Order %><% if $CustomerInvoices %>
    <section class="silvershop-order-block silvershop-order-invoices" aria-labelledby="silvershop-order-invoices-title">
        <h2 class="silvershop-order-page__title" id="silvershop-order-invoices-title"><%t SilverShop\Storefront.OrderInvoicesTitle "Invoices" %></h2>
        <ul class="silvershop-order-invoices__list" role="list">
            <% loop $CustomerInvoices %><li><a class="silvershop-ui-link" href="<% if $PdfLink %>$PdfLink<% else %>$DocumentURL/pdf<% end_if %>"><%t SilverShop\Storefront.OrderInvoice "Invoice {number} (PDF)" number=$Number %></a></li><% end_loop %>
            <% if $hasMethod('CustomerCreditMemos') %><% loop $CustomerCreditMemos %><li><a class="silvershop-ui-link" href="<% if $PdfLink %>$PdfLink<% else %>$DocumentURL/pdf<% end_if %>"><%t SilverShop\Storefront.OrderCreditNote "Credit note {number} (PDF)" number=$Number %></a></li><% end_loop %><% end_if %>
        </ul>
    </section>
<% end_if %><% end_with %>
