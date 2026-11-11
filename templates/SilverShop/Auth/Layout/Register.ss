<%-- silvershop/auth — storefront override of the standalone /register layout (narrow single panel). --%>
<div class="container">
    <nav class="breadcrumb" aria-label="<%t SilverShop\Storefront.Breadcrumb 'Breadcrumb' %>">
        <ol><li><a href="{$BaseHref}"><%t SilverShop\Storefront.Home 'Home' %></a></li><li><a href="Security/login"><%t SilverShop\Storefront.AuthSignIn 'Sign in' %></a></li><li><span aria-current="page"><%t SilverShop\Storefront.AuthCreateAccount 'Create account' %></span></li></ol>
    </nav>
</div>
<div class="container auth">
    <header class="auth__head">
        <span class="eyebrow"><%t SilverShop\Storefront.AuthEyebrow 'Account' %></span>
        <h1><%t SilverShop\Storefront.AuthCreateAccount 'Create account' %></h1>
        <p class="lede"><%t SilverShop\Storefront.AuthRegisterLede 'Create an account to track orders, reorder in a tap and keep your addresses, wishlist and alerts in one place.' %></p>
    </header>
    <section class="panel panel--tint auth-panel auth-panel--register auth-narrow">
        <% include SilverShop/Storefront/Includes/Auth/Benefits %>
        $Form
        <p class="auth-switch"><%t SilverShop\Storefront.AuthHaveAccount 'Already have an account?' %> <a href="Security/login"><%t SilverShop\Storefront.AuthSignIn 'Sign in' %></a></p>
    </section>
</div>
