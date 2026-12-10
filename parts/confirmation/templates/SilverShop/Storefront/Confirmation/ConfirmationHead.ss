<%-- What happened, in one look: thank you (or what went wrong), where the confirmation went and the order number.
     Scope: $SilverShopConfirmation. --%>
<div class="silvershop-confirmation-head silvershop-confirmation-head--$Tone">
    <span class="silvershop-confirmation-head__icon"><% if $Tone == 'good' %><% include SilverShop/Storefront/Icon Name='check' %><% else_if $Tone == 'wait' %><% include SilverShop/Storefront/Icon Name='clock' %><% else_if $Tone == 'bad' %><% include SilverShop/Storefront/Icon Name='alert' %><% else %><% include SilverShop/Storefront/Icon Name='close' %><% end_if %></span>
    <div class="silvershop-confirmation-head__body">
        <h1 class="silvershop-confirmation-head__title">$Title</h1>
        <p class="silvershop-confirmation-head__intro">$Intro<% if $EmailNote %><br>$EmailNote<% end_if %></p>
        <dl class="silvershop-confirmation-head__facts">
            <div><dt><%t SilverShop\Storefront.ConfirmationNumber "Order number" %></dt><dd>$Order.Reference</dd></div>
            <% if $Placed %><div><dt><%t SilverShop\Storefront.ConfirmationDate "Ordered on" %></dt><dd>$Placed</dd></div><% end_if %>
        </dl>
    </div>
</div>
