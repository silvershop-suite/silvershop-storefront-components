<%-- The order's invoices and credit notes (silvershop-suite/invoicing) as buttons in the order's head, with the guest's
     token in the link where the module gives one. The number is only there when there are more. Scope: the page, with $Order. --%>
<% with $Order %>
<% loop $CustomerInvoices %><a class="silvershop-ui-button silvershop-order-invoice" href="<% if $PdfLink %>$PdfLink<% else %>$DocumentURL/pdf<% end_if %>"><% include SilverShop/Storefront/Icon Name='file' %> <% if $TotalItems > 1 %><%t SilverShop\Storefront.OrderInvoice "Invoice {number} (PDF)" number=$Number %><% else %><%t SilverShop\Storefront.Invoice "Invoice (PDF)" %><% end_if %></a><% end_loop %>
<% if $hasMethod('CustomerCreditMemos') %><% loop $CustomerCreditMemos %><a class="silvershop-ui-button silvershop-order-invoice" href="<% if $PdfLink %>$PdfLink<% else %>$DocumentURL/pdf<% end_if %>"><% include SilverShop/Storefront/Icon Name='file' %> <%t SilverShop\Storefront.OrderCreditNote "Credit note {number} (PDF)" number=$Number %></a><% end_loop %><% end_if %>
<% end_with %>
