<%-- Themed typed feature value (silvershop/comparison). Scope: a ProductFeatureValue.
     Boolean → icon + word (never colour alone); Number → value + unit; String → text.
     Used by the comparison page override and the PDP specifications table. --%>
<% if $Feature %>
	<% if $Feature.ValueType == 'Boolean' %>
		<% if $Value %><span class="compare__bool compare__bool--yes"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"/></svg><%t SilverShop\Storefront.Yes "Yes" %></span><% else %><span class="compare__bool compare__bool--no">&mdash;<span class="visually-hidden"> <%t SilverShop\Storefront.No "No" %></span></span><% end_if %>
	<% else_if $Feature.ValueType == 'Number' %>
		$TypedValue.Nice<% if $Feature.Unit %>&#8239;$Feature.Unit.XML<% end_if %>
	<% else %>
		$Value.XML
	<% end_if %>
<% else %>
	<span class="compare__na">&mdash;<span class="visually-hidden"> <%t SilverShop\Storefront.NotApplicable "not applicable" %></span></span>
<% end_if %>
