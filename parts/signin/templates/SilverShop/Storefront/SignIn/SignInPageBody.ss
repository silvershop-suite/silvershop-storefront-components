<%-- Sign in, with create an account beside it when silvershop-suite/auth offers that. On a small screen the script makes two
     tabs of them (also opened by #register in the address); without script they stand below each other.
     Scope: Silverstripe's sign-in page. --%>
<% if $ClassName == 'mfa' %><% include SilverShop/Storefront/SignIn/SignInSteps %><% else %>
<div class="silvershop-ui silvershop-signin $SilverShopContainerClass" data-silvershop-signin>
    <header class="silvershop-signin__head">
        <p class="silvershop-signin__eyebrow"><%t SilverShop\Storefront.AuthEyebrow "Account" %></p>
        <h1 class="silvershop-signin__title"><%t SilverShop\Storefront.AuthWelcomeBack "Welcome back" %></h1>
        <% if $CanRegister %><p class="silvershop-signin__intro"><%t SilverShop\Storefront.AuthLoginLede "Sign in to your account — or create one in under a minute." %></p><% end_if %>
    </header>

    <% if $CanRegister %>
    <div class="silvershop-signin__tabs" role="tablist" aria-label="<%t SilverShop\Storefront.AuthTablist "Sign in or create an account" %>" data-silvershop-signin-tabs hidden>
        <button class="silvershop-signin__tab" type="button" role="tab" id="silvershop-signin-tab-signin" aria-controls="signin" aria-selected="true"><%t SilverShop\Storefront.AuthSignIn "Sign in" %></button>
        <button class="silvershop-signin__tab" type="button" role="tab" id="silvershop-signin-tab-register" aria-controls="register" aria-selected="false" tabindex="-1"><%t SilverShop\Storefront.AuthCreateAccount "Create account" %></button>
    </div>
    <% end_if %>

    <div class="silvershop-signin__panels">
        <section class="silvershop-signin-panel silvershop-signin-panel--tint" id="signin" aria-labelledby="silvershop-signin-title" data-silvershop-signin-panel>
            <div class="silvershop-signin-panel__head">
                <h2 class="silvershop-signin-panel__title" id="silvershop-signin-title"><%t SilverShop\Storefront.AuthSignIn "Sign in" %></h2>
                <p class="silvershop-signin-panel__intro"><%t SilverShop\Storefront.AuthLoginPanelLede "Enter the email and password for your account." %></p>
            </div>
            <% include SilverShop/Storefront/SignIn/SignInMessage Text=$Message, Type=$MessageType %>
            $Form
            <% include SilverShop/Storefront/SignIn/SignInAlternatives %>
        </section>

        <% if $CanRegister %>
        <section class="silvershop-signin-panel" id="register" aria-labelledby="silvershop-signin-register-title" data-silvershop-signin-panel>
            <div class="silvershop-signin-panel__head">
                <h2 class="silvershop-signin-panel__title" id="silvershop-signin-register-title"><%t SilverShop\Storefront.AuthCreateAccount "Create account" %></h2>
                <p class="silvershop-signin-panel__intro"><%t SilverShop\Storefront.AuthRegisterPanelLede "New here? Create an account and check out faster next time." %></p>
            </div>
            <% include SilverShop/Storefront/SignIn/SignInBenefits %>
            $RegisterForm
        </section>
        <% end_if %>
    </div>

    <% include SilverShop/Storefront/SignIn/SignInTrust %>
</div>
<% end_if %>
