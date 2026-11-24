<%-- Products that go with the cart, from silvershop-suite/related-products. Scope: the cart page. --%>
<% if $ModuleExists('silvershop-suite/related-products') %><% with $Cart %><% include SilverShop/RelatedProducts/Includes/CartCrossSells %><% end_with %><% end_if %>
