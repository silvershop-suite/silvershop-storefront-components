<%-- Ingredients and allergens (silvershop-suite/food-information), in the module's own markup. A variation with other ones than
     the product has its own below. Scope: the product page. --%>
<% if $HasFoodInformation || $SilverShopProductVariationFood %>
    <div class="silvershop-product-section silvershop-product-food">
        $FoodInformation
        <% loop $SilverShopProductVariationFood %>
            <details class="silvershop-product-food__variation">
                <summary class="silvershop-product-food__summary"><%t SilverShop\FoodInformation.Title "Ingredients and allergens" %>: $Name</summary>
                $HTML
            </details>
        <% end_loop %>
    </div>
<% end_if %>
