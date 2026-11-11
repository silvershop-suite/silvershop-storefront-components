<%-- Faceted navigation for the search results page (silvershop/search FacetView).
     Markup mirrors the PLP facets so the shared off-canvas drawer (Filters button /
     backdrop / close) and the sticky desktop sidebar behave identically. A facet
     whose options carry a Swatch (e.g. the colour facet) renders as a swatch grid;
     every other facet renders as a toggle-link option list. Each option Link toggles
     that value on/off (OR within a facet, paging reset) — computed by FacetView. --%>
<aside class="facets" id="facets" aria-label="<%t SilverShop\Storefront.FilterResults "Filter results" %>">
    <div class="facets__head">
        <h2 class="facets__title"><%t SilverShop\Storefront.Filters "Filters" %></h2>
        <button class="icon-btn facets__close" type="button" data-facets-close aria-label="<%t SilverShop\Storefront.CloseFilters "Close filters" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-close"/></svg></button>
    </div>

    <% loop $Facets %>
        <% if $Options.Count %>
            <section class="facet facet--$Name">
                <h3 class="facet__title">$Title.XML</h3>
                <% if $Options.First.Swatch %>
                    <ul class="facet__swatches">
                        <% loop $Options %>
                            <li><a class="facet__swatch<% if $Active %> is-active<% end_if %>" href="$Link" rel="nofollow" style="--swatch:$Swatch.ATT" title="$Label.ATT" aria-label="$Label.ATT ($Count)"<% if $Active %> aria-current="true"<% end_if %>></a></li>
                        <% end_loop %>
                    </ul>
                <% else %>
                    <ul class="facet__options">
                        <% loop $Options %>
                            <li><a class="facet__option<% if $Active %> is-active<% end_if %>" href="$Link" rel="nofollow"<% if $Active %> aria-current="true"<% end_if %>>$Label.XML <span class="facet__count">$Count</span></a></li>
                        <% end_loop %>
                    </ul>
                <% end_if %>
            </section>
        <% end_if %>
    <% end_loop %>

    <div class="facets__apply"><button class="btn btn--block" type="button" data-facets-close><%t SilverShop\Storefront.ShowResults "Show results" %></button></div>
</aside>
