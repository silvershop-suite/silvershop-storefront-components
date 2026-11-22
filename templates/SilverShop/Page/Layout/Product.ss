<%-- Product detail page (PDP). Scope: the ProductController / Product record.
     Composed from overridable Includes/Product/* parts; enrichments (gallery, brand,
     colours, reviews, related, upsells, bundle, downloads) are each soft-dep guarded
     and render nothing when their module is absent. The buy box's add-to-cart is core's
     real AddProductForm / VariationForm. --%>
<div class="container">
    <% include SilverShop/Storefront/Includes/Breadcrumb %>

    <div class="pdp">
        <% include SilverShop/Storefront/Includes/Product/Gallery %>
        <% include SilverShop/Storefront/Includes/Product/BuyBox %>
    </div>
</div>

<% include SilverShop/Storefront/Includes/Product/LongContent %>
<% include SilverShop/Storefront/Includes/Product/FoodInformation %>
<% include SilverShop/Storefront/Includes/Product/Bundle %>
<% include SilverShop/Storefront/Includes/Product/Upsells %>
<% include SilverShop/Storefront/Includes/Product/Reviews %>
<% include SilverShop/Storefront/Includes/Product/Related %>

<%-- Sticky add-to-cart bar — rendered once, last in <main> so keyboard/screen-reader
     users meet the real buy box first. Fixed; shown only while .pdp__actions is out of
     view (buybar.js). Desktop slides down under the header, phones slide up as a bottom
     bar. The §25 option-sheet modal for 2–3 unchosen attributes is deferred: a variation
     product's "Choose options" scrolls to + focuses the first unset picker in the buy box. --%>
<% include SilverShop/Storefront/Includes/Product/BuyBar %>
