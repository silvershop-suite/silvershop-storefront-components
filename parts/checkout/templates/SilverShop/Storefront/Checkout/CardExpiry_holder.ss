<%-- The card's expiry date on the payment page: month and year as one group with its own legend. Scope: the group. --%>
<fieldset class="$extraClass" id="$HolderID">
    <legend class="silvershop-checkout-card-expiry__legend">$Title</legend>
    <% loop $FieldList %>$FieldHolder<% end_loop %>
</fieldset>
