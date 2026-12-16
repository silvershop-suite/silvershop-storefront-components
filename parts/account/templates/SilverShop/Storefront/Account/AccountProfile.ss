<%-- Profile and settings: personal details and password side by side, each core's own form, then the blocks of
     modules (newsletter) and how to ask for the data. Scope: $SilverShopAccount. --%>
<div class="silvershop-account-settings">
    <section class="silvershop-account-panel" aria-labelledby="silvershop-account-details-title">
        <h2 class="silvershop-account-panel__title" id="silvershop-account-details-title"><%t SilverShop\Page\AccountPage_EditProfile.PersonalDetails "Personal details" %></h2>
        $ProfileForm
    </section>
    <section class="silvershop-account-panel" aria-labelledby="silvershop-account-password-title">
        <h2 class="silvershop-account-panel__title" id="silvershop-account-password-title"><%t SilverShop\Storefront.PasswordSecurity "Password &amp; security" %></h2>
        $PasswordForm
    </section>
    <% include SilverShop/Storefront/Account/AccountPlace Place='profile' %>
</div>
<% if $PrivacyLine %><p class="silvershop-account__privacy">$PrivacyLine</p><% end_if %>
