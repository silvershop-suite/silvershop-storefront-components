<%-- How strong a new password is and what makes it stronger. The script fills it in while typing. Argument: ID of the field. --%>
<div class="silvershop-signin-strength" data-silvershop-signin-score="0">
    <div class="silvershop-signin-strength__bar" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
    <p class="silvershop-signin-strength__label" id="{$ID}_strength"><span><%t SilverShop\Storefront.AuthStrength "Password strength" %></span> <strong aria-live="polite" data-silvershop-signin-words="<%t SilverShop\Storefront.AuthStrengthWords "Weak|Fair|Good|Strong" %>">&mdash;</strong></p>
</div>
<ul class="silvershop-signin-rules" id="{$ID}_rules">
    <li data-silvershop-signin-rule="length"><% include SilverShop/Storefront/Icon Name='check-circle' %> <%t SilverShop\Storefront.AuthRuleLength "At least 8 characters" %></li>
    <li data-silvershop-signin-rule="mix"><% include SilverShop/Storefront/Icon Name='check-circle' %> <%t SilverShop\Storefront.AuthRuleMix "Letters and numbers" %></li>
    <li data-silvershop-signin-rule="case"><% include SilverShop/Storefront/Icon Name='check-circle' %> <%t SilverShop\Storefront.AuthRuleCase "A capital or a symbol helps" %></li>
</ul>
