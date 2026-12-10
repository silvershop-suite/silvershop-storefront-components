<%-- The files that were bought, after paying (silvershop-suite/downloads). --%>
<tr><td class="silvershop-pad silvershop-ink" style="$SilverShopEmailStyle('section')"><h2 class="silvershop-ink" style="$SilverShopEmailStyle('heading')"><%t SilverShop\Storefront.Downloads "Downloads" %></h2>
<% loop $Downloads %><p style="$SilverShopEmailStyle('paragraph')"><a class="silvershop-link" href="$Link" style="$SilverShopEmailStyle('link')">$Title</a></p><% end_loop %></td></tr>
