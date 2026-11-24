<%-- Notices from other modules about the cart as a whole. Scope: the cart page. --%>
<% if $ModuleExists('silvershop-suite/shippability') %><% with $Cart %><% include SilverShop/Shippability/Includes/CartPickupOnlyBanner %><% end_with %><% end_if %>
