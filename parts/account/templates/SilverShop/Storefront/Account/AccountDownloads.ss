<%-- Everything the customer bought to download (silvershop-suite/downloads), with what can't be downloaded any more in
     words. Scope: the account page. --%>
<% with $SilverShopAccount %><% if $Downloads %>
    <section class="silvershop-account-block silvershop-account-downloads" id="downloads" aria-labelledby="silvershop-account-downloads-title">
        <h2 class="silvershop-account__subtitle" id="silvershop-account-downloads-title"><%t SilverShop\Storefront.AccountDownloads "Downloads" %></h2>
        <ul class="silvershop-account-downloads__list" role="list">
            <% loop $Downloads %>
                <li class="silvershop-account-download"><% if $Link %><a class="silvershop-ui-link" href="$Link">$Title</a><% else %>$Title<% end_if %><% if $Note %> <span class="silvershop-account-download__note">($Note)</span><% end_if %></li>
            <% end_loop %>
        </ul>
    </section>
<% end_if %><% end_with %>
