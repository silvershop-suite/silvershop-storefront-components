<%-- For a guest: an account, when the shop has a page to create one (silvershop-suite/auth). Otherwise the module's own
     include, which is empty until a site fills it in. Scope: $SilverShopConfirmation. --%>
<% if not $CurrentMember %>
    <% if $ModuleExists('silvershop-suite/auth') %>
        <% if $CanRegister %>
            <section class="silvershop-confirmation-account" aria-labelledby="silvershop-confirmation-account-title">
                <h2 class="silvershop-confirmation__title" id="silvershop-confirmation-account-title"><%t SilverShop\OrderConfirmation.AccountOfferHeading "Create an account" %></h2>
                <p><%t SilverShop\Storefront.ConfirmationAccount "With an account your next order goes faster." %></p>
                <a class="silvershop-ui-button" href="$RegisterLink"><%t SilverShop\OrderConfirmation.CreateAccountCta "Create an account" %></a>
            </section>
        <% end_if %>
    <% else_if $ModuleExists('silvershop-suite/order-confirmation') %><% include SilverShop/OrderConfirmation/Includes/CreateAccountOffer %><% end_if %>
<% end_if %>
