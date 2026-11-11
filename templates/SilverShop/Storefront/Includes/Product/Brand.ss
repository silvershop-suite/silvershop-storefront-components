<%-- PDP brand line (soft-dep: silvershop/brands). Renders nothing without the
     module or when the product has no brand. Scope: a product. --%>
<% if $ModuleExists('silvershop-suite/brands') && $Brand %>
    <p class="product-brand">
        <% with $Brand %>
            <% if $Link %><a class="product-brand__link" href="$Link">$Title.XML</a><% else %>$Title.XML<% end_if %>
        <% end_with %>
    </p>
<% end_if %>
