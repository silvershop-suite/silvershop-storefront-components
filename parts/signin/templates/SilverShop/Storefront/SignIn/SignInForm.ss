<%-- Core's sign-in form: its own fields, button and hidden fields, in this part's layout. After a failed sign-in the message
     gets the focus. A form built on it without a password, like the one for a forgotten password, gets the site's own form
     template. Scope: the form. --%>
<% if $Fields.dataFieldByName('Password') %>
<form $FormAttributes>
    <div class="silvershop-signin-form">
        <% include SilverShop/Storefront/SignIn/SignInMessage Text=$Message, Type=$MessageType, IsFocused=1 %>
        <% with $Fields.dataFieldByName('Email') %>
        <div class="silvershop-signin-field">
            <label class="silvershop-signin-field__label silvershop-signin-field__label--required" for="$ID"><%t SilverShop\Storefront.AuthEmail "Email" %></label>
            <% include SilverShop/Storefront/SignIn/SignInInput Type='email', Autocomplete='username', Icon='mail' %>
        </div>
        <% end_with %>
        <% with $Fields.dataFieldByName('Password') %>
        <div class="silvershop-signin-field">
            <label class="silvershop-signin-field__label silvershop-signin-field__label--required" for="$ID"><%t SilverShop\Storefront.AuthPassword "Password" %></label>
            <% include SilverShop/Storefront/SignIn/SignInPassword Autocomplete='current-password' %>
        </div>
        <% end_with %>
        <div class="silvershop-signin-form__row">
            <% if $Fields.dataFieldByName('Remember') %><% with $Fields.dataFieldByName('Remember') %>
            <label class="silvershop-signin-check">
                <input class="silvershop-signin-check__input" id="$ID" type="checkbox" name="$Name" value="1"<% if $Value %> checked<% end_if %>>
                <span><%t SilverShop\Storefront.AuthRemember "Keep me signed in" %></span>
            </label>
            <% end_with %><% end_if %>
            <a class="silvershop-signin__link" href="$LostPasswordURL"><%t SilverShop\Storefront.AuthForgot "Forgot password?" %></a>
        </div>
        <%-- A field of another module, such as a spam check --%>
        <div class="silvershop-ui-fields silvershop-signin-form__extra">
            <% loop $VisibleFields %><% if $Name != 'Email' && $Name != 'Password' && $Name != 'Remember' %>$FieldHolder<% end_if %><% end_loop %>
        </div>
        <% loop $HiddenFields %>$Field<% end_loop %>
        <button class="silvershop-ui-button silvershop-ui-button--primary silvershop-ui-button--block silvershop-signin-form__submit" type="submit" name="action_doLogin" value="1"><%t SilverShop\Storefront.AuthSignIn "Sign in" %></button>
    </div>
</form>
<% else %><% include SilverStripe/Forms/Form %><% end_if %>
