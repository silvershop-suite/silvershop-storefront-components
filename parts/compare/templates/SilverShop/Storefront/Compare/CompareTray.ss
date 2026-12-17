<%-- The bar at the bottom of the window with what this visitor compares; out of view while that is nothing. Put it at the end
     of the site's Page.ss, so it is there at once. Without that the script adds it. Argument: IsRefused (there was no room for
     one more). Scope: any page. --%>
<% if $SilverShopCompare %>
<section class="silvershop-ui silvershop-compare-tray" aria-label="<%t SilverShop\Storefront.CompareTray "Compare tray" %>" data-silvershop-compare-tray data-silvershop-compare-ids="$SilverShopCompare.IDs">
    <% if $SilverShopCompare.Count %>
        <div class="silvershop-compare-tray__container $SilverShopContainerClass">
            <div class="silvershop-compare-tray__inner">
                <p class="silvershop-compare-tray__label" tabindex="-1" data-silvershop-compare-heading><strong class="silvershop-compare-tray__title"><% include SilverShop/Storefront/Icon Name='compare' %> <%t SilverShop\Storefront.Compare "Compare" %></strong> <span class="silvershop-compare-tray__count">$SilverShopCompare.CountLabel<% if $SilverShopCompare.Max %> &middot; <% if $SilverShopCompare.IsFull %><%t SilverShop\Storefront.ComparisonFull "Comparison full" %><% else %><%t SilverShop\Storefront.NSlotsLeft "{count} left" count=$SilverShopCompare.SlotsLeft %><% end_if %><% end_if %></span></p>
                <ul class="silvershop-compare-tray__list" role="list">
                    <% loop $SilverShopCompare.Products %>
                        <li class="silvershop-compare-tray__item">
                            <% include SilverShop/Storefront/Compare/CompareImage Width=96 %>
                            <span class="silvershop-ui-hidden-text">$Title</span>
                            <a class="silvershop-compare-tray__remove" href="$SilverShopCompareLink" rel="nofollow" data-silvershop-compare-change aria-label="<%t SilverShop\Storefront.RemoveFromCompare "Remove {title} from the comparison" title=$Title %>"><% include SilverShop/Storefront/Icon Name='close' %></a>
                        </li>
                    <% end_loop %>
                    <% loop $SilverShopCompare.Slots %><li class="silvershop-compare-tray__item silvershop-compare-tray__item--slot" aria-hidden="true"><% include SilverShop/Storefront/Icon Name='plus' %></li><% end_loop %>
                </ul>
                <div class="silvershop-compare-tray__action">
                    <% if $SilverShopCompare.Count >= 2 %><a class="silvershop-ui-button silvershop-ui-button--primary silvershop-compare-tray__button" href="$SilverShopCompare.Link"><% include SilverShop/Storefront/Icon Name='compare' %> <%t SilverShop\Storefront.CompareNProducts "Compare {count} products" count=$SilverShopCompare.Count %></a><% else %><span class="silvershop-compare-tray__hint"><%t SilverShop\Storefront.AddOneMore "Add one more to compare" %></span><% end_if %>
                </div>
                <div class="silvershop-compare-tray__tools">
                    <a class="silvershop-ui-link" href="$SilverShopCompare.ClearLink" rel="nofollow" data-silvershop-compare-change><%t SilverShop\Storefront.Clear "Clear" %></a>
                    <button class="silvershop-compare-tray__toggle" type="button" aria-label="<%t SilverShop\Storefront.HideCompareTray "Hide compare tray" %>" data-silvershop-compare-small="1"><% include SilverShop/Storefront/Icon Name='chevron-down' %></button>
                </div>
                <% if $IsRefused %>
                    <div class="silvershop-compare-tray__notice" role="alert" data-silvershop-compare-notice><% include SilverShop/Storefront/Icon Name='warning' %><p class="silvershop-compare-tray__notice-text"><strong><%t SilverShop\Storefront.CompareExceeded "You can compare up to {count} products at a time" count=$SilverShopCompare.Max %></strong><br><%t SilverShop\Storefront.CompareExceededBody "Remove one from the tray to add another." %></p></div>
                <% end_if %>
            </div>
            <div class="silvershop-compare-tray__mini">
                <p class="silvershop-compare-tray__title"><% include SilverShop/Storefront/Icon Name='compare' %> $SilverShopCompare.Count <%t SilverShop\Storefront.SelectedToCompare "selected to compare" %></p>
                <% if $SilverShopCompare.Count >= 2 %><a class="silvershop-ui-button silvershop-compare-tray__mini-button" href="$SilverShopCompare.Link"><%t SilverShop\Storefront.Compare "Compare" %></a><% end_if %>
                <button class="silvershop-compare-tray__toggle silvershop-compare-tray__toggle--up" type="button" aria-label="<%t SilverShop\Storefront.ShowCompareTray "Show compare tray" %>" data-silvershop-compare-small=""><% include SilverShop/Storefront/Icon Name='chevron-down' %></button>
            </div>
        </div>
    <% end_if %>
</section>
<% end_if %>
