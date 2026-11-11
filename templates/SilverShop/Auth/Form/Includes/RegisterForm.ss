<%-- silvershop/auth — styled create-account form (SilverShop\Auth\Form\RegisterForm).
     Rendered as $RegisterForm in the login page's second panel AND as $Form on the standalone /register page.
     Fields: FirstName, Surname, Email, Password[_Password]/[_ConfirmPassword] (ConfirmedPasswordField),
     AgreeTerms, Newsletter (guarded), BackURL. a11y: required * (accent) + legend; aria-describedby/invalid;
     focusable error summary. Strength meter + show/hide progressively enhanced by auth.js. --%>
<form $FormAttributes>
    <p class="auth-form__legend"><span class="req">*</span> <%t SilverShop\Storefront.RequiredLegend 'indicates a required field' %></p>

    <% if $Message %>
        <div class="notice notice--danger" role="alert" tabindex="-1" data-auth-error-summary>
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-alert"/></svg>
            <div class="notice__body"><p>$Message</p></div>
        </div>
    <% end_if %>

    <div class="form-grid">
        <% with $Fields.dataFieldByName('FirstName') %>
        <div class="field span-3<% if $Message %> is-invalid<% end_if %>">
            <label class="field__label" for="$ID"><%t SilverShop\Storefront.AuthFirstName 'First name' %> <span class="req" aria-hidden="true">*</span></label>
            <input class="input" id="$ID" type="text" name="$Name" value="$Value.ATT" autocomplete="given-name" required<% if $Message %> aria-invalid="true" aria-describedby="{$ID}_Message"<% end_if %>>
            <% if $Message %><span class="field__error" id="{$ID}_Message"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-x-circle"/></svg> $Message</span><% end_if %>
        </div>
        <% end_with %>

        <% with $Fields.dataFieldByName('Surname') %>
        <div class="field span-3<% if $Message %> is-invalid<% end_if %>">
            <label class="field__label" for="$ID"><%t SilverShop\Storefront.AuthLastName 'Last name' %> <span class="req" aria-hidden="true">*</span></label>
            <input class="input" id="$ID" type="text" name="$Name" value="$Value.ATT" autocomplete="family-name" required<% if $Message %> aria-invalid="true" aria-describedby="{$ID}_Message"<% end_if %>>
            <% if $Message %><span class="field__error" id="{$ID}_Message"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-x-circle"/></svg> $Message</span><% end_if %>
        </div>
        <% end_with %>

        <% with $Fields.dataFieldByName('Email') %>
        <div class="field span-6<% if $Message %> is-invalid<% end_if %>">
            <label class="field__label" for="$ID"><%t SilverShop\Storefront.AuthEmail 'Email' %> <span class="req" aria-hidden="true">*</span></label>
            <div class="input-icon input-icon--start">
                <span class="input-icon__start"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-mail"/></svg></span>
                <input class="input" id="$ID" type="email" name="$Name" value="$Value.ATT" autocomplete="email" inputmode="email" spellcheck="false" required aria-describedby="{$ID}_hint<% if $Message %> {$ID}_Message<% end_if %>">
            </div>
            <span class="field__hint" id="{$ID}_hint"><%t SilverShop\Storefront.AuthEmailHint "You'll use it to sign in; we'll send order updates there." %></span>
            <% if $Message %><span class="field__error" id="{$ID}_Message"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-x-circle"/></svg> $Message</span><% end_if %>
        </div>
        <% end_with %>

        <% with $Fields.fieldByName('Password').PasswordField %>
        <div class="field span-6">
            <label class="field__label" for="$ID"><%t SilverShop\Storefront.AuthPassword 'Password' %> <span class="req" aria-hidden="true">*</span></label>
            <div class="input-icon">
                <input class="input" id="$ID" type="password" name="$Name" autocomplete="new-password" minlength="8" required data-strength-input aria-describedby="{$ID}_strength {$ID}_rules">
                <span class="input-icon__end input-icon__end--action">
                    <button class="pw-toggle" type="button" aria-pressed="false" aria-label="<%t SilverShop\Storefront.AuthShowPassword 'Show password' %>" aria-controls="$ID" data-pw-toggle="$ID"><svg class="icon icon--eye" aria-hidden="true" focusable="false"><use href="#i-eye"/></svg><svg class="icon icon--eye-off" aria-hidden="true" focusable="false"><use href="#i-eye-off"/></svg></button>
                </span>
            </div>
            <div class="strength" data-score="0" data-strength-meter>
                <div class="strength__bar" aria-hidden="true"><span class="strength__seg"></span><span class="strength__seg"></span><span class="strength__seg"></span><span class="strength__seg"></span></div>
                <p class="strength__label" id="{$ID}_strength"><span><%t SilverShop\Storefront.AuthStrength 'Password strength' %></span><strong aria-live="polite" data-strength-label>&mdash;</strong></p>
            </div>
            <ul class="pw-rules" id="{$ID}_rules" data-pw-rules>
                <li data-rule="length"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check-circle"/></svg><%t SilverShop\Storefront.AuthRuleLength 'At least 8 characters' %></li>
                <li data-rule="mix"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check-circle"/></svg><%t SilverShop\Storefront.AuthRuleMix 'Letters and numbers' %></li>
                <li data-rule="case"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check-circle"/></svg><%t SilverShop\Storefront.AuthRuleCase 'A capital or a symbol helps' %></li>
            </ul>
        </div>
        <% end_with %>

        <% with $Fields.fieldByName('Password').ConfirmPasswordField %>
        <div class="field span-6">
            <label class="field__label" for="$ID"><%t SilverShop\Storefront.AuthConfirmPassword 'Confirm password' %> <span class="req" aria-hidden="true">*</span></label>
            <div class="input-icon">
                <input class="input" id="$ID" type="password" name="$Name" autocomplete="new-password" required>
                <span class="input-icon__end input-icon__end--action">
                    <button class="pw-toggle" type="button" aria-pressed="false" aria-label="<%t SilverShop\Storefront.AuthShowPassword 'Show password' %>" aria-controls="$ID" data-pw-toggle="$ID"><svg class="icon icon--eye" aria-hidden="true" focusable="false"><use href="#i-eye"/></svg><svg class="icon icon--eye-off" aria-hidden="true" focusable="false"><use href="#i-eye-off"/></svg></button>
                </span>
            </div>
        </div>
        <% end_with %>
    </div>

    <div class="auth-consent">
        <% with $Fields.dataFieldByName('AgreeTerms') %>
        <div class="field<% if $Message %> is-invalid<% end_if %>">
            <label class="check">
                <input class="check__input" id="$ID" type="checkbox" name="$Name" value="1"<% if $Value %> checked<% end_if %> required<% if $Message %> aria-invalid="true" aria-describedby="{$ID}_Message"<% end_if %>>
                <span class="check__label"><%t SilverShop\Storefront.AuthAgreePre 'I agree to the' %> <% if $Top.SiteConfig.TermsPage %><a href="$Top.SiteConfig.TermsPage.Link"><%t SilverShop\Storefront.AuthTerms 'Terms &amp; Conditions' %></a><% else %><%t SilverShop\Storefront.AuthTerms 'Terms &amp; Conditions' %><% end_if %> <%t SilverShop\Storefront.AuthAgreeAnd 'and' %> <%t SilverShop\Storefront.AuthPrivacy 'Privacy Policy' %>. <span class="req" aria-hidden="true">*</span></span>
            </label>
            <% if $Message %><span class="field__error" id="{$ID}_Message"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-x-circle"/></svg> $Message</span><% end_if %>
        </div>
        <% end_with %>

        <% with $Fields.dataFieldByName('Newsletter') %>
        <label class="check">
            <input class="check__input" type="checkbox" name="$Name" value="1"<% if $Value %> checked<% end_if %> aria-describedby="{$ID}_hint">
            <span class="check__label"><%t SilverShop\Storefront.AuthNewsletter 'Email me new products and offers' %> <small id="{$ID}_hint"><%t SilverShop\Storefront.AuthNewsletterHint 'Unsubscribe anytime.' %></small></span>
        </label>
        <% end_with %>
    </div>

    <% with $Fields.dataFieldByName('BackURL') %>$Field<% end_with %>
    <% with $Fields.dataFieldByName('SecurityID') %>$Field<% end_with %>

    <button class="btn btn--lg btn--block" type="submit" name="action_doRegister" value="1"><%t SilverShop\Storefront.AuthCreateAccount 'Create account' %></button>
</form>
