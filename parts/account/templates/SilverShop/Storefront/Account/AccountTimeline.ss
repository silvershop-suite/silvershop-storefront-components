<%-- The progress of one order in five steps, or a line that it was cancelled. Data from core's status only, no
     invented tracking. Scope: an AccountOrderRow. --%>
<% if $IsCancelled %>
    <p class="silvershop-account-timeline-cancelled"><% include SilverShop/Storefront/Icon Name='info' %> <%t SilverShop\Storefront.OrderCancelled "This order was cancelled." %></p>
<% else %>
    <ol class="silvershop-account-timeline" aria-label="<%t SilverShop\Storefront.OrderProgress "Order progress" %>">
        <% loop $Steps %>
            <li class="silvershop-account-timeline__step silvershop-account-timeline__step--$State"<% if $State == 'current' %> aria-current="step"<% end_if %>>
                <strong>$Title</strong>
                <% if $Time %><span class="silvershop-account-timeline__time">$Time</span><% end_if %>
                <% if $Note %><span class="silvershop-account-timeline__time">$Note</span><% end_if %>
            </li>
        <% end_loop %>
    </ol>
<% end_if %>
