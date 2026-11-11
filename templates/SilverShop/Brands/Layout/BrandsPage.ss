<%-- Brands index (silvershop/brands BrandsPage). Theme override of the module's
     default Layout. A designed brand directory: a banded page header with an A–Z
     jump bar, an optional Featured spotlight strip, then the brands grouped A–Z
     into cards (logo/name/product count). Built on the storefront design system
     (tokens + .page-header / .block / grid atoms) so every skin applies and the
     skin switcher works. Reference: work/storefront-design/shop-brands.html.

     Guard: namespaced to SilverShop\Brands\BrandsPage, so only resolved when
     silvershop/brands is installed. $Brands / $FeaturedBrands come from the page
     type; $StorefrontGroupedBrands / $StorefrontBrandAlphabet / $StorefrontBrandCount
     are added by StorefrontBrandsExtension (theme). --%>

<header class="page-header page-header--band brands-header">
    <div class="container">
        <% include SilverShop/Storefront/Includes/Breadcrumb %>
        <span class="eyebrow brands-header__eyebrow"><%t SilverShop\Storefront.OurMakers "Our makers" %></span>
        <h1 class="display page-header__title">$Title.XML</h1>
        <% if $Content %>
            <div class="lede brands-header__lede prose">$Content</div>
        <% else_if $StorefrontBrandCount %>
            <p class="lede brands-header__lede"><%t SilverShop\Storefront.BrandsLede "The makers behind the catalogue — {count} to explore." count=$StorefrontBrandCount %></p>
        <% end_if %>
        <% if $StorefrontGroupedBrands.Count %>
            <nav class="brand-az" aria-label="<%t SilverShop\Storefront.JumpToLetter "Jump to a letter" %>">
                <% loop $StorefrontBrandAlphabet %>
                    <% if $HasBrands %>
                        <a class="brand-az__item" href="#$Anchor">$Letter</a>
                    <% else %>
                        <span class="brand-az__item brand-az__item--empty" aria-disabled="true">$Letter</span>
                    <% end_if %>
                <% end_loop %>
            </nav>
        <% end_if %>
    </div>
</header>

<% if $FeaturedBrands.Count %>
    <section class="block block--tint brands-featured" aria-labelledby="featured-title">
        <div class="container">
            <div class="block__head">
                <div>
                    <span class="eyebrow"><%t SilverShop\Storefront.Spotlight "In the spotlight" %></span>
                    <h2 id="featured-title"><%t SilverShop\Storefront.FeaturedBrands "Featured brands" %></h2>
                </div>
            </div>
            <ul class="brand-feature-grid">
                <% loop $FeaturedBrands %>
                    <% include SilverShop/Storefront/Includes/Brands/BrandFeature %>
                <% end_loop %>
            </ul>
        </div>
    </section>
<% end_if %>

<section class="block brands-az-section" aria-label="<%t SilverShop\Storefront.AllBrands "All brands" %>">
    <div class="container">
        <% if $StorefrontGroupedBrands.Count %>
            <% loop $StorefrontGroupedBrands %>
                <div class="brand-letter-group" id="$Anchor">
                    <h2 class="brand-letter">$Letter</h2>
                    <ul class="brand-grid">
                        <% loop $Brands %>
                            <% include SilverShop/Storefront/Includes/Brands/BrandCard %>
                        <% end_loop %>
                    </ul>
                </div>
            <% end_loop %>
        <% else %>
            <p class="brands-empty"><%t SilverShop\Storefront.NoBrands "No brands to show yet." %></p>
        <% end_if %>
    </div>
</section>
