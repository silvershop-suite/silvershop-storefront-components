<%-- silvershop/comparison ProductComparisonPage — storefront override (matches
     work/storefront-design/shop-compare.html). Module class names are kept verbatim
     so the module contract still holds; the .compare* classes are theme chrome.

     Products are columns (padded to the cap via $ComparedTableList), attributes are
     grouped rows ($GroupedFeatures + $Top.ValueColumnsForFeature from
     StorefrontCompareExtension). The table is a real <table> and the remove links are
     real links to the module's remove action, so the page works with no JS; the diff
     highlighting, "show differences only", collapsible groups, floating header and
     column nav are compare.js enhancements. --%>
<div class="container">

    <% include SilverShop/Storefront/Includes/Breadcrumb %>

    <% if $Comp %>
        <div class="silvershop-product-comparison compare" data-compare>

            <div class="compare__head">
                <div>
                    <h1 class="compare__title"><%t SilverShop\Storefront.Compare "Compare" %> <span data-compare-count-label>$StorefrontCompareCount</span></h1>
                    <% if $Content %><div class="compare__sub">$Content</div><% else %><p class="compare__sub"><%t SilverShop\Storefront.CompareSub "Up to {max} at a time. Add another from any product card or product page." max=$StorefrontCompareMax %></p><% end_if %>
                </div>
                <div class="compare__tools">
                    <label class="switch"><input class="switch__input" type="checkbox" data-compare-diff><span><%t SilverShop\Storefront.ShowDifferencesOnly "Show differences only" %></span></label>
                    <span class="compare__diffcount" data-compare-diffcount aria-live="polite"></span>
                    <button class="btn btn--ghost btn--sm" type="button" data-compare-share><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-link"/></svg> <%t SilverShop\Storefront.CopyLink "Copy link" %></button>
                    <button class="btn btn--ghost btn--sm" type="button" data-compare-clear><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-x-circle"/></svg> <%t SilverShop\Storefront.ClearAll "Clear all" %></button>
                    <div class="compare__nav" role="group" aria-label="<%t SilverShop\Storefront.ScrollProducts "Scroll products" %>">
                        <button class="icon-btn" type="button" data-compare-prev aria-label="<%t SilverShop\Storefront.PreviousProducts "Previous products" %>" disabled><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-left"/></svg></button>
                        <button class="icon-btn" type="button" data-compare-next aria-label="<%t SilverShop\Storefront.NextProducts "Next products" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-right"/></svg></button>
                    </div>
                </div>
            </div>

            <div class="compare__scroll silvershop-product-comparison__table" role="region" aria-label="<%t SilverShop\Storefront.CompareTableLabel "Comparison table (scrolls sideways)" %>" tabindex="0" data-compare-scroll>
                <table class="compare__table silvershop-product-comparison__grid" data-compare-table>
                    <caption class="visually-hidden"><%t SilverShop\Storefront.CompareCaption "Comparison of {count} products. Rows that differ are marked." count=$StorefrontCompareCount %></caption>
                    <colgroup>
                        <col class="compare__col compare__col--label">
                        <% loop $ComparedTableList %><col class="compare__col compare__col--product"><% end_loop %>
                    </colgroup>

                    <thead class="silvershop-product-comparison__head">
                        <tr class="compare__products silvershop-product-comparison__row">
                            <td class="compare__corner"><strong data-compare-n>$StorefrontCompareCount</strong> <%t SilverShop\Storefront.OfNProducts "of {max} products" max=$StorefrontCompareMax %><br><span data-compare-left><%t SilverShop\Storefront.NSlotsLeft "{count} left" count=$StorefrontCompareSlotsLeft %></span></td>
                            <% loop $ComparedTableList %>
                                <% if $Product %>
                                    <% with $Product %>
                                        <th scope="col" class="compare__product silvershop-product-comparison__cell" data-product="$ID" data-title="$Title.ATT" data-price="$Price.Nice" data-href="$Link"<% if $Image %> data-img="$Image.Fill(160,160).URL"<% end_if %> data-action="<% if $Variations %>options<% else %>add<% end_if %>">
                                            <div class="compare__product-inner">
                                                <a class="icon-btn compare__remove silvershop-product-comparison__remove-link" href="$CompareRemoveLink" data-compare-remove data-product="$ID" data-title="$Title.ATT" aria-label="<%t SilverShop\Storefront.RemoveFromCompare "Remove {title} from the comparison" title=$Title.ATT %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-close"/></svg></a>
                                                <a href="$Link" tabindex="-1" aria-hidden="true"><% if $Image %><span class="media"><img class="compare__product-image" src="$Image.Fill(300,300).URL" alt="$Title.ATT" width="300" height="300" loading="lazy"></span><% else %><span class="media media--1"><svg class="media__art" aria-hidden="true" focusable="false"><use href="#i-box"/></svg></span><% end_if %></a>
                                                <% if not $canPurchase %>
                                                    <div class="silvershop-product-card__badges"><span class="badge badge--soldout"><%t SilverShop\Storefront.SoldOut "Sold out" %></span></div>
                                                <% else_if $StorefrontStockBadge %>
                                                    <div class="silvershop-product-card__badges"><span class="badge badge--stock">$StorefrontStockBadge.Label</span></div>
                                                <% end_if %>
                                                <% if $ModuleExists('silvershop-suite/brands') && $Brand %><p class="compare__product-brand">$Brand.Title.XML</p><% end_if %>
                                                <h2 class="compare__product-title"><a class="silvershop-product-comparison__title-link" href="$Link">$Title.XML</a></h2>
                                                <% if $ModuleExists('silvershop-suite/reviews') && $HasReviews %><% include SilverShop/Storefront/Includes/Rating Percent=$AverageRatingPercent, Value=$AverageRating, Count=$RatingCount, ShowValue=true, ExtraClass='rating--sm' %><% end_if %>
                                                <p class="silvershop-price silvershop-product-comparison__cell--price"><span class="silvershop-price__value">$Price.Nice</span></p>
                                                <% if not $canPurchase %>
                                                    <p class="stock stock--out"><span class="stock__dot" aria-hidden="true"></span><span><strong><%t SilverShop\Storefront.SoldOut "Sold out" %></strong></span></p>
                                                <% else_if $StorefrontStockBadge %>
                                                    <p class="stock stock--low"><span class="stock__dot" aria-hidden="true"></span><span><strong>$StorefrontStockBadge.Label</strong> &middot; <%t SilverShop\Storefront.OrderSoon "order soon" %></span></p>
                                                <% else %>
                                                    <p class="stock"><span class="stock__dot" aria-hidden="true"></span><span><strong><%t SilverShop\Storefront.InStock "In stock" %></strong></span></p>
                                                <% end_if %>
                                                <% if $Variations %>
                                                    <a class="btn btn--secondary btn--sm silvershop-product-comparison__add-link" href="$Link"><span class="btn__txt"><%t SilverShop\Storefront.ChooseOptions "Choose options" %></span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"/></svg></a>
                                                <% else_if $canPurchase %>
                                                    <form class="silvershop-product-card__form js-add-to-cart" method="post" action="$addLink" data-silvershop-cart-add="$Title.ATT"><button class="btn btn--sm silvershop-product-comparison__add-link" type="submit"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart"/></svg><span class="btn__txt"><%t SilverShop\Storefront.AddToCart "Add to cart" %></span></button></form>
                                                <% end_if %>
                                            </div>
                                        </th>
                                    <% end_with %>
                                <% else_if $IsFirstNonProduct %>
                                    <td class="compare__product compare__product--empty">
                                        <a class="compare__slot" href="$Top.StorefrontShopLink"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-plus"/></svg><span><%t SilverShop\Storefront.AddAProduct "Add a product" %></span><small data-compare-left><%t SilverShop\Storefront.NSlotsLeft "{count} left" count=$Top.StorefrontCompareSlotsLeft %></small></a>
                                    </td>
                                <% else %>
                                    <td class="compare__product compare__product--empty"></td>
                                <% end_if %>
                            <% end_loop %>
                        </tr>
                    </thead>

                    <% loop $GroupedFeatures %>
                        <tbody class="compare__group">
                            <tr class="compare__group-row">
                                <th scope="rowgroup" class="compare__group-label"><button class="compare__group-toggle" type="button" aria-expanded="true"><% if $Group %>$Group.Title.XML<% else %><%t SilverShop\Storefront.OtherFeatures "Other" %><% end_if %> <span class="compare__group-n"></span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chev-down"/></svg></button></th>
                                <td class="compare__group-fill" colspan="$Top.StorefrontCompareMax"></td>
                            </tr>
                            <% loop $Features %>
                                <tr class="compare__row silvershop-product-comparison__row silvershop-product-comparison__row--feature">
                                    <th scope="row" class="silvershop-product-comparison__cell silvershop-product-comparison__cell--feature">$Title.XML</th>
                                    <% loop $Top.ValueColumnsForFeature($ID) %>
                                        <% if $HasProduct %>
                                            <td class="silvershop-product-comparison__cell silvershop-product-comparison__cell--feature-value"><% if $Value %><% with $Value %><% include SilverShop\Comparison\Includes\TypedValue %><% end_with %><% else %><span class="compare__na">&mdash;<span class="visually-hidden"> <%t SilverShop\Storefront.NotApplicable "not applicable" %></span></span><% end_if %></td>
                                        <% else %>
                                            <td class="compare__cell--empty"></td>
                                        <% end_if %>
                                    <% end_loop %>
                                </tr>
                            <% end_loop %>
                        </tbody>
                    <% end_loop %>

                    <tfoot class="silvershop-product-comparison__foot">
                        <tr class="compare__foot silvershop-product-comparison__row silvershop-product-comparison__row--add">
                            <th scope="row" class="compare__corner-foot"><%t SilverShop\Storefront.Price "Price" %></th>
                            <% loop $ComparedTableList %>
                                <% if $Product %>
                                    <% with $Product %>
                                        <td class="silvershop-product-comparison__cell silvershop-product-comparison__cell--add">
                                            <p class="silvershop-price"><span class="silvershop-price__value">$Price.Nice</span></p>
                                            <% if $Variations %>
                                                <a class="btn btn--secondary btn--sm silvershop-product-comparison__add-link" href="$Link"><span class="btn__txt"><%t SilverShop\Storefront.ChooseOptions "Choose options" %></span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"/></svg></a>
                                            <% else_if $canPurchase %>
                                                <form class="silvershop-product-card__form js-add-to-cart" method="post" action="$addLink" data-silvershop-cart-add="$Title.ATT"><button class="btn btn--sm silvershop-product-comparison__add-link" type="submit"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart"/></svg><span class="btn__txt"><%t SilverShop\Storefront.AddToCart "Add to cart" %></span></button></form>
                                            <% end_if %>
                                        </td>
                                    <% end_with %>
                                <% else %>
                                    <td class="compare__cell--empty"></td>
                                <% end_if %>
                            <% end_loop %>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <p class="compare__legend"><span><i class="compare__legend-swatch" aria-hidden="true"></i> <%t SilverShop\Storefront.LegendDiffer "Highlighted rows differ between the products" %></span><span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"/></svg> <%t SilverShop\Storefront.LegendYes "Yes / available" %></span><span><span class="compare__na">&mdash;</span> <%t SilverShop\Storefront.LegendNa "Not applicable" %></span></p>
        </div>
    <% end_if %>

    <div class="silvershop-product-comparison__empty cart-empty compare-empty" data-compare-empty<% if $Comp %> hidden<% end_if %>>
        <span class="cart-empty__icon compare-empty__icon" aria-hidden="true"><svg class="icon" focusable="false"><use href="#i-compare"/></svg></span>
        <h2 class="silvershop-product-comparison__empty-heading"><%t SilverShop\Storefront.CompareEmptyHeading "Nothing to compare yet" %></h2>
        <p class="silvershop-product-comparison__empty-text"><%t SilverShop\Storefront.CompareEmptyText "Pick two or more products with the compare button on a product card or product page — up to four at a time — and they line up here, side by side." %></p>
        <div class="cart-empty__actions"><a class="btn" href="$StorefrontShopLink"><%t SilverShop\Storefront.BrowseProducts "Browse products" %></a></div>
    </div>
</div>

<%-- floating compact product header — built by compare.js from the table header, synced with the scroll region --%>
<div class="compare__bar" data-compare-bar aria-hidden="true"></div>
