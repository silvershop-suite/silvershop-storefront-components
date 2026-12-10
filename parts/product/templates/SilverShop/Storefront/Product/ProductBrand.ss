<%-- The brand (silvershop-suite/brands), with a link when the shop has a page for it. Scope: the product page. --%>
<% with $Brand %>
    <p class="silvershop-product-brand"><% if $Link %><a class="silvershop-product-brand__link" href="$Link">$Title</a><% else %>$Title<% end_if %></p>
<% end_with %>
