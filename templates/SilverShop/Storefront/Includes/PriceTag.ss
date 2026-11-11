<%-- Reusable price atom (design .silvershop-price markup). Scope: a buyable with a
     $Price (Currency). Optional include args:
       Size='lg'    — larger PDP/quick-view price
       Was=…        — a struck-through "was" price (sale); adds --sale
       ShowNote=true — render the VAT/shipping note line
       Class=…      — extra class(es) on the <p> (e.g. buybar__price) --%>
<p class="silvershop-price<% if $Size %> silvershop-price--$Size<% end_if %><% if $Was %> silvershop-price--sale<% end_if %><% if $Class %> $Class<% end_if %>">
    <span class="silvershop-price__value">$Price.Nice</span>
    <% if $Was %><s class="silvershop-price__was">$Was</s><% end_if %>
    <% if $ShowNote %><span class="silvershop-price__note"><%t SilverShop\Storefront.PriceNote "Incl. VAT" %></span><% end_if %>
</p>
