<%-- PLP category hero/intro. Scope: the category page. Full CMS content is shown
     as SEO prose at the foot of the listing (Layout/ProductCategory.ss), so the
     header stays a title + short lede (the category's meta description). --%>
<header class="plp-header">
    <h1>$Title.XML</h1>
    <% if $MetaDescription %><p class="lede">$MetaDescription.XML</p><% end_if %>
</header>
