<%-- Storefront override of silvershop/core AccountPage_editprofile.ss.
     Profile & settings: core EditAccountForm (personal details) + ChangePasswordForm,
     plus a guarded newsletter "Email preferences" panel (silvershop/newsletter).
     Only core-backed controls are rendered — no invented saved-cards / 2FA UI.
     Owner: account (F). --%>
<div class="container">
    <% include SilverShop/Storefront/Includes/Breadcrumb %>
</div>

<div class="container account">

    <% include SilverShop\Includes\AccountNavigation %>

    <div class="silvershop-account silvershop-account--edit-profile">

        <section class="account-section" id="profile" aria-labelledby="profile-title">
            <div class="account-section__head">
                <div><span class="eyebrow"><%t SilverShop\Storefront.Account 'Account' %></span><h1 class="silvershop-account__title" id="profile-title"><%t SilverShop\Storefront.ProfileSettings 'Profile &amp; settings' %></h1></div>
            </div>

            <div class="settings-grid">
                <div class="panel">
                    <h2 class="panel__title"><%t SilverShop\Page\AccountPage_EditProfile.PersonalDetails 'Personal details' %></h2>
                    <div class="silvershop-account__form silvershop-account__form--edit">
                        $EditAccountForm
                    </div>
                </div>

                <div class="panel">
                    <h2 class="panel__title"><%t SilverShop\Storefront.PasswordSecurity 'Password &amp; security' %></h2>
                    <div class="silvershop-account__form silvershop-account__form--password">
                        $ChangePasswordForm
                    </div>
                </div>

                <% if $CurrentMember.hasMethod('NewsletterSubscription') %>
                <div class="panel">
                    <h2 class="panel__title"><%t SilverShop\Storefront.EmailPreferences 'Email preferences' %></h2>
                    <div class="pref-list">
                        <div class="pref">
                            <div>
                                <strong><%t SilverShop\Storefront.Newsletter 'Newsletter' %></strong>
                                <span>
                                    <% if $CurrentMember.NewsletterSubscribed %><%t SilverShop\Storefront.Subscribed 'You are subscribed.' %><% else %><%t SilverShop\Storefront.NotSubscribed 'You are not subscribed.' %><% end_if %>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="cluster" style="margin-top: var(--space-4)">
                        <a class="btn btn--secondary btn--sm" href="{$Link('newsletter')}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-mail"/></svg> <%t SilverShop\Storefront.ManagePreferences 'Manage email preferences' %></a>
                    </div>
                </div>
                <% end_if %>
            </div>
        </section>

    </div>
</div>
