<%-- Withdrawing from the purchase (silvershop-suite/withdrawal 2.0 or later): the button with the last day when that is
     known, or why there is none. Scope: the page, with $Order. --%>
<% with $Order.WithdrawalInfo %>
    <section class="silvershop-order-block silvershop-order-withdrawal silvershop-order-withdrawal--$State" aria-labelledby="silvershop-order-withdrawal-title">
        <h2 class="silvershop-order-page__title" id="silvershop-order-withdrawal-title"><%t SilverShop\Storefront.OrderWithdrawalTitle "Withdrawal" %></h2>
        <% loop $Lines %><p>$Text</p><% end_loop %>
        <% if $Link %><p><a class="<% if $CanWithdraw %>silvershop-ui-button<% else %>silvershop-ui-link<% end_if %>" href="$Link">$LinkTitle</a></p><% end_if %>
    </section>
<% end_with %>
