<%-- PLP faceted-navigation sidebar (soft-dep: silvershop/search). Renders the
     module's $SearchFacets generically into the design .facets markup: a collapsible
     section per facet (collapse is pure CSS on the toggle's aria-expanded, flipped by
     the theme JS), colour facets as swatch chips, every other facet as count links
     (bookmarkable, OR-within-a-facet, no-JS). Renders nothing without the module or
     when the category has no facets. Scope: the category page. --%>
<% if $ModuleExists('silvershop-suite/search') && $SearchFacets %>
<aside class="facets" id="facets" aria-label="<%t SilverShop\Storefront.FilterProducts "Filter products" %>">
    <div class="facets__head">
        <h2 class="facets__title"><%t SilverShop\Storefront.Filters "Filters" %></h2>
        <button class="icon-btn facets__close" type="button" data-facets-close aria-label="<%t SilverShop\Storefront.CloseFilters "Close filters" %>"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-close"/></svg></button>
    </div>

    <% loop $SearchFacets %>
        <% if $Options.Count %>
        <section class="facet facet--$Name">
            <h3 class="facet__title"><button class="facet__toggle" type="button" aria-expanded="true" aria-controls="facet-$Name">$Title.XML <svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-chev-down"/></svg></button></h3>
            <% if $Options.First.Swatch %>
                <div class="facet__body" id="facet-$Name">
                    <ul class="facet__swatches">
                        <% loop $Options %>
                            <li><a class="facet__swatch<% if $Active %> is-active<% end_if %>" href="$Link" style="--swatch: $Swatch"<% if $Active %> aria-current="true"<% end_if %> aria-label="$Label.ATT" title="$Label.ATT"></a></li>
                        <% end_loop %>
                    </ul>
                </div>
            <% else %>
                <ul class="facet__options" id="facet-$Name">
                    <% loop $Options %>
                        <li><a class="facet__option<% if $Active %> is-active<% end_if %>" href="$Link"<% if $Active %> aria-current="true"<% end_if %>>$Label.XML <span class="facet__count">$Count</span></a></li>
                    <% end_loop %>
                </ul>
            <% end_if %>
        </section>
        <% end_if %>
    <% end_loop %>

    <div class="facets__apply"><button class="btn btn--block" type="button" data-facets-close><%t SilverShop\Storefront.ShowResults "Show results" %></button></div>
</aside>
<div class="drawer-backdrop"></div>
<% end_if %>
