<%-- The page after ordering, in every state. $SilverShopConfirmation holds the order in words; the parts below have that as
     their scope. Scope: the checkout page. --%>
<div class="silvershop-ui silvershop-confirmation silvershop-confirmation--$SilverShopConfirmation.State $SilverShopContainerClass" data-silvershop-confirmation>
    <div class="silvershop-confirmation__layout">
        <div class="silvershop-confirmation__main">
            <% with $SilverShopConfirmation %>
                <% include SilverShop/Storefront/Confirmation/ConfirmationHead %>
                <% if $IsPending %><% include SilverShop/Storefront/Confirmation/ConfirmationWaiting %><% end_if %>
                <% if $Reason %><p class="silvershop-ui-message silvershop-ui-message--bad" role="alert">$Reason</p><% end_if %>
                <% if $HasRetry %><% include SilverShop/Storefront/Confirmation/ConfirmationRetry %><% end_if %>
                <% if $Steps %><% include SilverShop/Storefront/Confirmation/ConfirmationSteps %><% end_if %>
            <% end_with %>
            <% if $SilverShopConfirmation.IsSuccess && $PurchaseComplete %><div class="silvershop-confirmation__content">$PurchaseComplete</div><% end_if %>
        </div>
        <% with $SilverShopConfirmation %>
            <section class="silvershop-confirmation__order" aria-labelledby="silvershop-confirmation-order-title">
                <% include SilverShop/Storefront/Confirmation/ConfirmationOrder %>
            </section>
            <div class="silvershop-confirmation__more">
                <% if $Rows %><% include SilverShop/Storefront/Confirmation/ConfirmationDetails %><% end_if %>
                <% include SilverShop/Storefront/Confirmation/ConfirmationLinks ContinueLink=$Up.ContinueLink %>
                <%-- Withdrawing from the purchase (silvershop-suite/withdrawal 2.0 or later), as on the order's page --%>
                <% if $IsSuccess && $Order.hasMethod('WithdrawalInfo') %><% include SilverShop/Storefront/Order/OrderWithdrawal %><% end_if %>
                <% if $IsSuccess %><% include SilverShop/Storefront/Confirmation/ConfirmationAccount %><% end_if %>
                <% include SilverShop/Storefront/Confirmation/ConfirmationExtra %>
            </div>
        <% end_with %>
    </div>
</div>
