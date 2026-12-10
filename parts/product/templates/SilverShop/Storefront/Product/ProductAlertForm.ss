<%-- Under a product, size or date that is sold out. With other sizes left it waits until a sold-out one is chosen: the script
     shows it then for that one, and without the script it is there with a list. After sending, only what happens next. Scope:
     the form (ProductAlertForm). --%>
<form $AttributesHTML data-silvershop-product-alert="<% if $IsWaiting %>waiting<% end_if %>">
    <p class="silvershop-product-alert__title"><% if $IsForDate %><%t SilverShop\Storefront.AlertDate "Notify me when a place becomes free" %><% else %><%t SilverShop\Storefront.NotifyMeBack "Notify me when it's back" %><% end_if %></p>
    <% if $Message %><p class="silvershop-ui-message<% if $MessageType == 'good' %> silvershop-ui-message--good<% else_if $MessageType == 'error' %> silvershop-ui-message--bad<% end_if %>" role="status">$Message</p><% end_if %>
    <% if not $IsSent %>
        <div class="silvershop-product-alert__fields" data-silvershop-product-alert-fields>
            <% if $Fields.dataFieldByName('VariationID') %><% with $Fields.dataFieldByName('VariationID') %>
                <div class="silvershop-product-field silvershop-product-alert__field" data-silvershop-product-alert-which>
                    <label for="$ID">$Title</label>
                    $Field
                    <% if $Message %><p class="silvershop-ui-error" id="{$ID}_error">$Message</p><% end_if %>
                </div>
            <% end_with %><% end_if %>
            <% with $Fields.dataFieldByName('Email') %>
                <div class="silvershop-product-field silvershop-product-alert__field">
                    <label for="$ID">$Title</label>
                    <input class="silvershop-ui-input"<% if $Message %> aria-invalid="true" aria-describedby="{$ID}_error"<% end_if %> $getAttributesHTML('class')>
                    <% if $Message %><p class="silvershop-ui-error" id="{$ID}_error">$Message</p><% end_if %>
                </div>
            <% end_with %>
            <% loop $Actions %><button class="silvershop-ui-button silvershop-product-alert__submit" type="submit" name="$Name" id="$ID" value="1">$Title</button><% end_loop %>
            <p class="silvershop-ui-hint silvershop-product-alert__hint"><%t SilverShop\Storefront.AlertHint "One email, as soon as it can be ordered." %></p>
            <% if $Honeypot %><label class="silvershop-ui-hidden-text" aria-hidden="true"><%t SilverShop\Storefront.NotifyHoneypot "Leave this field empty" %> <input type="text" name="$Honeypot" tabindex="-1" autocomplete="off"></label><% end_if %>
            <% if $Controller.StockAlertExtraFields %>$Controller.StockAlertExtraFields<% end_if %>
        </div>
    <% end_if %>
    <% loop $HiddenFields %>$Field<% end_loop %>
</form>
