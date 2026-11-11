<%-- PDP digital-delivery note (soft-dep: silvershop/downloads). Shown only when the
     product has a download attached (ProductHasDownloads, from StorefrontProductExtension,
     which already guards on the module). Scope: a product. --%>
<% if $ProductHasDownloads %>
    <p class="stock">
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-box"/></svg>
        <span><strong><%t SilverShop\Storefront.DigitalDownload "Digital download" %></strong> — <%t SilverShop\Storefront.DigitalDownloadNote "delivered instantly, available in your account after purchase" %></span>
    </p>
<% end_if %>
