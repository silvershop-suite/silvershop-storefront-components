<%-- The order: lines, totals, and what is paid or still to pay. --%>
<tr><td class="silvershop-pad" style="$SilverShopEmailStyle('section')"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f4f4f4" class="silvershop-frame silvershop-tint" style="$SilverShopEmailStyle('tint')"><tr><td class="silvershop-box" style="$SilverShopEmailStyle('box')"><h2 class="silvershop-ink" style="$SilverShopEmailStyle('heading')"><%t SilverShop\Storefront.OrderSummary "Order summary" %> <span class="silvershop-muted" style="$SilverShopEmailStyle('count')">&nbsp;$CountLabel</span></h2>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="$SilverShopEmailStyle('lines')">
<% loop $Lines %><% include SilverShop/Storefront/Email/EmailLine HasPhotos=$Up.HasPhotos %><% end_loop %></table>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="silvershop-line" style="$SilverShopEmailStyle('totals')">
<% loop $Totals %><% include SilverShop/Storefront/Email/EmailAmount %><% end_loop %></table>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="silvershop-line" style="$SilverShopEmailStyle('sum')">
<tr><td class="silvershop-ink" valign="top" style="$SilverShopEmailStyle('total-label')"><strong><%t SilverShop\Model\Order.Total "Total" %></strong><% if $TaxNote %> <span class="silvershop-muted" style="$SilverShopEmailStyle('note')">$TaxNote</span><% end_if %></td><td class="silvershop-ink" valign="top" align="right" style="$SilverShopEmailStyle('total')"><strong>$Total</strong></td></tr>
<% loop $PaymentAmounts %><% include SilverShop/Storefront/Email/EmailAmount %><% end_loop %></table>
</td></tr></table></td></tr>
