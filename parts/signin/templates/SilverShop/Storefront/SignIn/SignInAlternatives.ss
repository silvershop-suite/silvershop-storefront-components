<%-- Other ways to sign in (a link by email, a passkey), from modules through silvershop-suite/auth's updateLoginAlternatives().
     Nothing without one. --%>
<% if $LoginAlternatives %>
<div class="silvershop-signin-alternatives">
    <p class="silvershop-signin-alternatives__title"><%t SilverShop\Storefront.AuthOrContinue "or continue with" %></p>
    <% loop $LoginAlternatives %>
    <a class="silvershop-signin__link" href="$Link.ATT">$Title</a><% if $Description %> <small>$Description</small><% end_if %>
    <% end_loop %>
</div>
<% end_if %>
