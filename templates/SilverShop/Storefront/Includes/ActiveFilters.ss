<%-- Active-filter chips (soft-dep: silvershop/search). One removable pill per selected facet value, above the
     product grid, with a "Clear all" that strips every filter. Pure links — works with no JS; each remove-link is the
     facet's own toggle link (removes just that value, keeps the rest, resets paging).

     Callers pass the active filters one of two equivalent ways, both guarded by $HasActiveFilters:
       Category PLP : include with Chips=$ActiveFilters  (flat {Label, RemoveLink}, from StorefrontListingExtension)
       Search page  : include with FacetList=$Facets     (the in-scope FacetView, looped for $Active options — avoids
                                                           re-running the search backend)
     $HasActiveFilters and $ClearAllLink are request-based accessors in controller scope on every listing. --%>
<% if $HasActiveFilters %>
<div class="chips plp__chips" aria-label="<%t SilverShop\Storefront.ActiveFilters "Active filters" %>">
    <% if $Chips %>
        <% loop $Chips %>
            <a class="chip" href="$RemoveLink.ATT" aria-label="<%t SilverShop\Storefront.RemoveFilter 'Remove filter: {label}' label=$Label %>">$Label.XML <span class="chip__remove" aria-hidden="true"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-close"/></svg></span></a>
        <% end_loop %>
    <% else_if $FacetList %>
        <% loop $FacetList %>
            <% loop $Options %>
                <% if $Active %>
                    <a class="chip" href="$Link.ATT" aria-label="<%t SilverShop\Storefront.RemoveFilter 'Remove filter: {label}' label=$Label %>">$Label.XML <span class="chip__remove" aria-hidden="true"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-close"/></svg></span></a>
                <% end_if %>
            <% end_loop %>
        <% end_loop %>
    <% end_if %>
    <a class="chips__clear" href="$ClearAllLink.ATT"><%t SilverShop\Storefront.ClearAll "Clear all" %></a>
</div>
<% end_if %>
