<%-- All brands: title with a bar of letters, the featured brands, then every brand under its first letter. The bands are as
     wide as the page, with the site's container in them. Scope: the brands page. --%>
<div class="silvershop-ui silvershop-brands">
    <header class="silvershop-brands__head">
        <div class="silvershop-brands__container $SilverShopContainerClass">
            <% include SilverShop/Storefront/Brands/BrandsHeadTop %>
            <p class="silvershop-brands__eyebrow"><%t SilverShop\Storefront.OurMakers "Our makers" %></p>
            <h1 class="silvershop-brands__title">$Title</h1>
            <% if $Content %>
                <div class="silvershop-brands__intro">$Content</div>
            <% else_if $SilverShopBrands.Count %>
                <p class="silvershop-brands__intro"><%t SilverShop\Storefront.BrandsLede "The makers behind the catalogue — {count} to explore." count=$SilverShopBrands.Count %></p>
            <% end_if %>
            <% if $SilverShopBrands.Count %>
                <nav class="silvershop-brands__letters" aria-label="<%t SilverShop\Storefront.JumpToLetter "Jump to a letter" %>">
                    <ul class="silvershop-brands__letter-list" role="list">
                        <% loop $SilverShopBrands.Letters %><li><% if $Link %><a class="silvershop-brands__letter-link" href="$Link">$Letter</a><% else %><span class="silvershop-brands__letter-link silvershop-brands__letter-link--empty" aria-hidden="true">$Letter</span><% end_if %></li><% end_loop %>
                    </ul>
                </nav>
            <% end_if %>
        </div>
    </header>
    <% if $SilverShopBrands.Featured.Count %>
        <section class="silvershop-brands__featured" aria-labelledby="silvershop-brands-featured">
            <div class="silvershop-brands__container $SilverShopContainerClass">
                <p class="silvershop-brands__eyebrow"><%t SilverShop\Storefront.Spotlight "In the spotlight" %></p>
                <h2 class="silvershop-brands__subtitle" id="silvershop-brands-featured"><%t SilverShop\Storefront.FeaturedBrands "Featured brands" %></h2>
                <ul class="silvershop-brands__featured-list" role="list">
                    <% loop $SilverShopBrands.Featured %><li><% include SilverShop/Storefront/Brands/BrandFeature %></li><% end_loop %>
                </ul>
            </div>
        </section>
    <% end_if %>
    <section class="silvershop-brands__all" aria-label="<%t SilverShop\Storefront.AllBrands "All brands" %>">
        <div class="silvershop-brands__container $SilverShopContainerClass">
            <% if $SilverShopBrands.Count %>
                <% loop $SilverShopBrands.Groups %>
                    <div class="silvershop-brands__group" id="$Anchor">
                        <h2 class="silvershop-brands__letter">$Letter</h2>
                        <ul class="silvershop-brands__list" role="list">
                            <% loop $Brands %><li><% include SilverShop/Storefront/Brands/BrandCard %></li><% end_loop %>
                        </ul>
                    </div>
                <% end_loop %>
            <% else %>
                <p class="silvershop-brands__none"><%t SilverShop\Storefront.NoBrands "No brands to show yet." %></p>
            <% end_if %>
        </div>
    </section>
</div>
