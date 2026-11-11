<%-- Sticky bottom compare tray (silvershop/comparison). Rendered on every page when
     the module is installed; guarded in Page.ss by $ModuleExists('silvershop/comparison').
     Server-renders the current session's comparison so it works with no JS (the CTA is a
     real link to the comparison page, each remove is a real link to the module's remove
     action) and carries data-* so compare.js can mirror the selection into localStorage
     for instant cross-page rendering. compare.js re-renders [data-tray-items], the counts
     and [data-tray-actions], shows the padded empty slots, the collapsed mini handle and
     the cap notice. --%>
<div class="compare-tray<% if $StorefrontCompareCount %> is-visible<% end_if %>" data-compare-tray data-max="$StorefrontCompareMax" data-compare-url="$StorefrontComparisonLink" role="region" aria-label="<%t SilverShop\Storefront.CompareTray "Compare tray" %>"<% if not $StorefrontCompareCount %> inert<% end_if %>>
    <div class="container">
        <div class="compare-tray__inner">
            <div class="compare-tray__label">
                <strong><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-compare"/></svg> <%t SilverShop\Storefront.Compare "Compare" %></strong>
                <span><span data-tray-count>$StorefrontCompareCount <%t SilverShop\Storefront.OfCount "of" %> $StorefrontCompareMax</span> &middot; <span data-tray-left><% if $StorefrontCompareSlotsLeft %><%t SilverShop\Storefront.NSlotsLeft "{count} left" count=$StorefrontCompareSlotsLeft %><% else %><%t SilverShop\Storefront.ComparisonFull "Comparison full" %><% end_if %></span></span>
                <button class="compare-tray__clear" type="button" data-tray-clear><%t SilverShop\Storefront.Clear "Clear" %></button>
                <button class="icon-btn compare-tray__collapse" type="button" data-tray-collapse aria-expanded="true" aria-label="<%t SilverShop\Storefront.HideCompareTray "Hide compare tray" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-down"/></svg></button>
            </div>
            <ul class="compare-tray__items" data-tray-items aria-label="<%t SilverShop\Storefront.SelectedProducts "Selected products" %>">
                <% loop $StorefrontCompareItems %>
                    <li class="compare-tray__item" data-product="$ID" data-title="$Title.ATT" data-href="$Link"<% if $Image %> data-img="$Image.Fill(96,96).URL"<% end_if %>>
                        <a href="$Link" tabindex="-1" aria-hidden="true"><% if $Image %><span class="media"><img src="$Image.Fill(96,96).URL" alt="" width="96" height="96"></span><% else %><span class="media media--1" aria-hidden="true"><svg class="media__art" focusable="false"><use href="#i-box"/></svg></span><% end_if %></a>
                        <span class="compare-tray__item-title">$Title.XML</span>
                        <a class="compare-tray__remove" href="$CompareRemoveLink" data-tray-remove="$ID" aria-label="<%t SilverShop\Storefront.RemoveFromCompareShort "Remove {title} from compare" title=$Title.ATT %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-close"/></svg></a>
                    </li>
                <% end_loop %>
            </ul>
            <div class="compare-tray__actions">
                <span data-tray-actions><% if $StorefrontCompareCount >= 2 %><a class="btn" href="$StorefrontComparisonLink"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-compare"/></svg> <%t SilverShop\Storefront.CompareNProducts "Compare {count} products" count=$StorefrontCompareCount %></a><% else %><span class="compare-tray__hint"><%t SilverShop\Storefront.AddOneMore "Add one more to compare" %></span><% end_if %></span>
                <button class="compare-tray__clear" type="button" data-tray-clear><%t SilverShop\Storefront.Clear "Clear" %></button>
                <button class="icon-btn compare-tray__collapse" type="button" data-tray-collapse aria-expanded="true" aria-label="<%t SilverShop\Storefront.HideCompareTray "Hide compare tray" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-down"/></svg></button>
            </div>
            <div class="notice notice--warning compare-tray__notice silvershop-compare-message silvershop-compare-message--exceeded" data-tray-notice role="alert" hidden><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-alert"/></svg><div class="notice__body"><p class="notice__title silvershop-compare-message__heading"><%t SilverShop\Storefront.CompareExceeded "You can compare up to {count} products at a time" count=$StorefrontCompareMax %></p><p class="silvershop-compare-message__body"><%t SilverShop\Storefront.CompareExceededBody "Remove one from the tray to add another." %></p></div></div>
        </div>
        <div class="compare-tray__mini">
            <strong><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-compare"/></svg> <span data-tray-n>$StorefrontCompareCount</span> <%t SilverShop\Storefront.SelectedToCompare "selected to compare" %></strong>
            <span class="cluster" style="--cluster:.5rem"><a class="btn btn--secondary btn--sm" href="$StorefrontComparisonLink" data-tray-go<% if $StorefrontCompareCount < 2 %> hidden<% end_if %>><%t SilverShop\Storefront.Compare "Compare" %></a><button class="icon-btn compare-tray__collapse" type="button" data-tray-collapse aria-expanded="false" aria-label="<%t SilverShop\Storefront.ShowCompareTray "Show compare tray" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-down"/></svg></button></span>
        </div>
    </div>
</div>
