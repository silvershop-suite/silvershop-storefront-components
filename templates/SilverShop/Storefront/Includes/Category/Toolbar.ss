<%-- PLP toolbar: a mobile "Filters" button (only when the search facet sidebar is
     present), the result count, and the sort control — a <select> that GETs back to this
     page (core silvershop/listsorter drives the sorting; bookmarkable). The form carries
     the active filters as hidden fields so changing sort keeps them; JS auto-submits on
     change, a <noscript> Apply button is the no-JS fallback. Scope: the category page. --%>
<div class="toolbar">
    <% if $ModuleExists('silvershop-suite/search') && $SearchFacets %>
        <button class="btn btn--secondary btn--sm toolbar__filters" type="button" data-facets-open aria-controls="facets"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-filter"/></svg> <%t SilverShop\Storefront.Filters "Filters" %></button>
    <% end_if %>
    <p class="toolbar__count"><strong>$Products.TotalItems</strong> <%t SilverShop\Storefront.Products "products" %></p>
    <% if $Sorter %>
        <form class="toolbar__sort" method="get" action="$Link" data-sort-form>
            <% loop $SortFormHiddenFields %><input type="hidden" name="$Name.ATT" value="$Value.ATT"><% end_loop %>
            <label class="toolbar__sort-label" for="plp-sort"><%t SilverShop\Storefront.SortBy "Sort by" %></label>
            <div class="select-wrap">
                <select class="select" id="plp-sort" name="sort" data-sort-select>
                    <option value=""><%t SilverShop\Storefront.SortRecommended "Recommended" %></option>
                    <% loop $Sorter.Sorts %>
                        <option value="$ID.ATT"<% if $IsCurrent %> selected<% end_if %>>$Title.XML</option>
                    <% end_loop %>
                </select>
            </div>
            <noscript><button class="btn btn--sm toolbar__sort-apply" type="submit"><%t SilverShop\Storefront.SortApply "Apply" %></button></noscript>
        </form>
    <% end_if %>
</div>
