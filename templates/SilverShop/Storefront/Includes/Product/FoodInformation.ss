<%-- PDP food information (silvershop-suite/food-information): ingredients, allergens, claims, nutrition and label
     information, as a full-width band under the description. Nothing when the module isn't installed or the product
     isn't food. Scope: a product. --%>
<% if $HasFoodInformation %>
<section class="block block--food-information">
    <div class="container container--narrow">
        <div class="prose">
            $FoodInformation
        </div>
    </div>
</section>
<% end_if %>
