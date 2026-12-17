<%-- Create an account, on its own page (silvershop-suite/auth). Scope: that page. --%>
<div class="silvershop-ui silvershop-signin $SilverShopContainerClass" data-silvershop-signin>
    <header class="silvershop-signin__head">
        <p class="silvershop-signin__eyebrow"><%t SilverShop\Storefront.AuthEyebrow "Account" %></p>
        <h1 class="silvershop-signin__title"><%t SilverShop\Storefront.AuthCreateAccount "Create account" %></h1>
        <p class="silvershop-signin__intro"><%t SilverShop\Storefront.AuthRegisterLede "Create an account to track orders, reorder in a tap and keep your addresses, wishlist and alerts in one place." %></p>
    </header>
    <div class="silvershop-signin-panel silvershop-signin-panel--tint silvershop-signin-panel--narrow">
        <% include SilverShop/Storefront/SignIn/SignInBenefits %>
        $Form
        <p class="silvershop-signin-panel__switch"><%t SilverShop\Storefront.AuthHaveAccount "Already have an account?" %> <a class="silvershop-signin__link" href="$LoginURL"><%t SilverShop\Storefront.AuthSignIn "Sign in" %></a></p>
    </div>
</div>
