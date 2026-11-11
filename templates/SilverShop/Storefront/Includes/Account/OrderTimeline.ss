<%-- Account order status stepper. Scope: an Order.
     Maps SilverShop's Order.Status enum (Unpaid → Paid → Processing → Sent →
     Complete) onto the design's 5-step horizontal timeline. Cancelled orders
     show a notice instead of the stepper. Data-driven only — no invented
     tracking/ETA. Owner: account (F). --%>
<% if $Status == "AdminCancelled" || $Status == "MemberCancelled" %>
    <p class="order-timeline-cancelled">
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-info"/></svg>
        <%t SilverShop\Storefront.OrderCancelled "This order was cancelled." %>
    </p>
<% else %>
    <ol class="order-timeline" aria-label="<%t SilverShop\Storefront.OrderProgress "Order progress" %>">
        <li class="order-timeline__step order-timeline__step--<% if $DisplayStatus == "pending" %>done<% else_if $Status == "Unpaid" %>current<% else %>done<% end_if %>">
            <strong><%t SilverShop\Storefront.StepConfirmed "Confirmed" %></strong>
            <% if $Placed %><time>$Placed.Nice</time><% end_if %>
        </li>
        <li class="order-timeline__step order-timeline__step--<% if $DisplayStatus == "pending" %>pending<% else_if $Status == "Paid" %>current<% else_if $Status == "Processing" || $Status == "Sent" || $Status == "Complete" %>done<% else %>future<% end_if %>">
            <strong><%t SilverShop\Storefront.StepPaid "Paid" %></strong>
            <% if $DisplayStatus == "pending" %><span class="order-timeline__note"><%t SilverShop\Storefront.AwaitingConfirmation "Awaiting confirmation" %></span><% else_if $Paid %><time>$Paid.Nice</time><% end_if %>
        </li>
        <li class="order-timeline__step order-timeline__step--<% if $Status == "Processing" %>current<% else_if $Status == "Sent" || $Status == "Complete" %>done<% else %>future<% end_if %>">
            <strong><%t SilverShop\Storefront.StepProcessing "Processing" %></strong>
        </li>
        <li class="order-timeline__step order-timeline__step--<% if $Status == "Sent" %>current<% else_if $Status == "Complete" %>done<% else %>future<% end_if %>">
            <strong><%t SilverShop\Storefront.StepShipped "Shipped" %></strong>
        </li>
        <li class="order-timeline__step order-timeline__step--<% if $Status == "Complete" %>current<% else %>future<% end_if %>">
            <strong><%t SilverShop\Storefront.StepDelivered "Delivered" %></strong>
        </li>
    </ol>
<% end_if %>
