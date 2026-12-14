<%-- Details and password, each core's own form, then the blocks of modules (newsletter) and how to ask for the data.
     Scope: $SilverShopAccount. --%>
<section class="silvershop-account-section" aria-labelledby="silvershop-account-details-title">
    <h2 class="silvershop-account__subtitle" id="silvershop-account-details-title"><%t SilverShop\Storefront.AccountDetails "Your details" %></h2>
    $ProfileForm
</section>
<section class="silvershop-account-section" aria-labelledby="silvershop-account-password-title">
    <h2 class="silvershop-account__subtitle" id="silvershop-account-password-title"><%t SilverShop\Storefront.AccountPassword "Password" %></h2>
    $PasswordForm
</section>
<% include SilverShop/Storefront/Account/AccountPlace Place='profile' %>
<% if $PrivacyLine %><p class="silvershop-account__privacy">$PrivacyLine</p><% end_if %>
