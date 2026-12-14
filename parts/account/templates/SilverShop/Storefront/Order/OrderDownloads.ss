<%-- The files of this order (silvershop-suite/downloads), once it is paid. Scope: the page, with $Order. --%>
<% with $Order %><% if $DownloadLinksForOrder %>
    <section class="silvershop-order-block silvershop-order-downloads" aria-labelledby="silvershop-order-downloads-title">
        <h2 class="silvershop-order-page__title" id="silvershop-order-downloads-title"><%t SilverShop\Storefront.AccountDownloads "Downloads" %></h2>
        <ul class="silvershop-order-downloads__list" role="list">
            <% loop $DownloadLinksForOrder %><li><a class="silvershop-ui-link" href="$Link">$Title</a></li><% end_loop %>
        </ul>
    </section>
<% end_if %><% end_with %>
