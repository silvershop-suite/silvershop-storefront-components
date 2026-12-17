<%-- The form of silvershop-suite/auth to create an account, on its own page and beside signing in. The script shows how strong
     the password is; the server decides. Scope: the form. --%>
<form $FormAttributes>
    <div class="silvershop-signin-form silvershop-signin-form--register">
        <p class="silvershop-signin-form__required"><%t SilverShop\Storefront.RequiredLegend "indicates a required field" %></p>
        <% include SilverShop/Storefront/SignIn/SignInMessage Text=$Message, Type=$MessageType, IsFocused=1 %>

        <div class="silvershop-signin-form__fields">
            <% with $Fields.dataFieldByName('FirstName') %>
            <div class="silvershop-signin-field silvershop-signin-field--half">
                <label class="silvershop-signin-field__label silvershop-signin-field__label--required" for="$ID"><%t SilverShop\Storefront.AuthFirstName "First name" %></label>
                <% include SilverShop/Storefront/SignIn/SignInInput Type='text', Autocomplete='given-name' %>
            </div>
            <% end_with %>
            <% with $Fields.dataFieldByName('Surname') %>
            <div class="silvershop-signin-field silvershop-signin-field--half">
                <label class="silvershop-signin-field__label silvershop-signin-field__label--required" for="$ID"><%t SilverShop\Storefront.AuthLastName "Last name" %></label>
                <% include SilverShop/Storefront/SignIn/SignInInput Type='text', Autocomplete='family-name' %>
            </div>
            <% end_with %>
            <% with $Fields.dataFieldByName('Email') %>
            <div class="silvershop-signin-field">
                <label class="silvershop-signin-field__label silvershop-signin-field__label--required" for="$ID"><%t SilverShop\Storefront.AuthEmail "Email" %></label>
                <% include SilverShop/Storefront/SignIn/SignInInput Type='email', Autocomplete='email', Icon='mail', HasHint=1 %>
            </div>
            <% end_with %>
            <% with $Fields.dataFieldByName('Password') %>
            <div class="silvershop-signin-field" data-silvershop-signin-strength>
                <label class="silvershop-signin-field__label silvershop-signin-field__label--required" for="$PasswordField.ID"><%t SilverShop\Storefront.AuthPassword "Password" %></label>
                <% include SilverShop/Storefront/SignIn/SignInPassword ID=$PasswordField.ID, Name=$PasswordField.Name, Autocomplete='new-password', IsNew=1 %>
                <% include SilverShop/Storefront/SignIn/PasswordStrength ID=$PasswordField.ID %>
            </div>
            <div class="silvershop-signin-field">
                <label class="silvershop-signin-field__label silvershop-signin-field__label--required" for="$ConfirmPasswordField.ID"><%t SilverShop\Storefront.AuthConfirmPassword "Confirm password" %></label>
                <% include SilverShop/Storefront/SignIn/SignInPassword ID=$ConfirmPasswordField.ID, Name=$ConfirmPasswordField.Name, Autocomplete='new-password', IsRepeat=1, FirstID=$PasswordField.ID %>
            </div>
            <% end_with %>
        </div>

        <div class="silvershop-signin-form__consent">
            <% with $Fields.dataFieldByName('AgreeTerms') %>
            <div class="silvershop-signin-field">
                <label class="silvershop-signin-check">
                    <input class="silvershop-signin-check__input" id="$ID" type="checkbox" name="$Name" value="1"<% if $Value %> checked<% end_if %> required<% if $Message %> aria-invalid="true" aria-describedby="{$ID}_error"<% end_if %>>
                    <span class="silvershop-signin-field__label--required"><%t SilverShop\Storefront.AuthAgreePre "I agree to the" %> <% if $SiteConfig.TermsPage %><a class="silvershop-signin__link" href="$SiteConfig.TermsPage.Link"><%t SilverShop\Storefront.AuthTerms "Terms &amp; Conditions" %></a><% else %><%t SilverShop\Storefront.AuthTerms "Terms &amp; Conditions" %><% end_if %> <%t SilverShop\Storefront.AuthAgreeAnd "and" %> <%t SilverShop\Storefront.AuthPrivacy "Privacy Policy" %>.</span>
                </label>
                <% include SilverShop/Storefront/SignIn/SignInError %>
            </div>
            <% end_with %>
            <% if $Fields.dataFieldByName('Newsletter') %><% with $Fields.dataFieldByName('Newsletter') %>
            <label class="silvershop-signin-check">
                <input class="silvershop-signin-check__input" id="$ID" type="checkbox" name="$Name" value="1"<% if $Value %> checked<% end_if %> aria-describedby="{$ID}_hint">
                <span><%t SilverShop\Storefront.AuthNewsletter "Email me new products and offers" %> <small class="silvershop-signin-check__hint" id="{$ID}_hint"><%t SilverShop\Storefront.AuthNewsletterHint "Unsubscribe anytime." %></small></span>
            </label>
            <% end_with %><% end_if %>
        </div>

        <%-- A field of another module, such as a spam check --%>
        <div class="silvershop-ui-fields silvershop-signin-form__extra">
            <% loop $VisibleFields %><% if $Name != 'FirstName' && $Name != 'Surname' && $Name != 'Email' && $Name != 'Password' && $Name != 'AgreeTerms' && $Name != 'Newsletter' %>$FieldHolder<% end_if %><% end_loop %>
        </div>
        <% loop $HiddenFields %>$Field<% end_loop %>
        <button class="silvershop-ui-button silvershop-ui-button--primary silvershop-ui-button--block silvershop-signin-form__submit" type="submit" name="action_doRegister" value="1"><%t SilverShop\Storefront.AuthCreateAccount "Create account" %></button>
    </div>
</form>
