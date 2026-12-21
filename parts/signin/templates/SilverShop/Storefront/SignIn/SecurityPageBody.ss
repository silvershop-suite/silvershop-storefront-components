<%-- Forgotten password, new password and confirm signing out: one narrow panel with Silverstripe's own text and form, and
     the way back to signing in. A message comes instead of the text: Silverstripe puts it in both.
     Scope: Silverstripe's sign-in page. --%>
<% if $ClassName == 'mfa' %><% include SilverShop/Storefront/SignIn/SignInSteps %><% else %>
<div class="silvershop-ui silvershop-signin silvershop-signin--single $SilverShopContainerClass" data-silvershop-signin>
    <% if $Title %>
    <header class="silvershop-signin__head">
        <h1 class="silvershop-signin__title">$Title</h1>
    </header>
    <% end_if %>
    <div class="silvershop-signin-panel silvershop-signin-panel--tint silvershop-signin-panel--narrow">
        <% if $Message %><% include SilverShop/Storefront/SignIn/SignInMessage Text=$Message, Type=$MessageType %>
        <% else_if $Content %><div class="silvershop-signin-panel__text">$Content</div><% end_if %>
        <% if $Form %><div class="silvershop-ui-fields silvershop-signin-panel__form">$Form</div><% end_if %>
        <% if not $CurrentMember %>
        <p class="silvershop-signin-panel__switch"><a class="silvershop-signin__back" href="$LoginURL"><% include SilverShop/Storefront/Icon Name='chevron-left' %> <%t SilverShop\Storefront.AuthBackToSignIn "Back to sign in" %></a></p>
        <% end_if %>
    </div>
</div>
<% end_if %>
