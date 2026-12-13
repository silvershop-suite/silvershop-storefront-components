<%-- The product's image (or the shop's default one), cut to its photo shape by the server, or a tile of the same size. No alt
     text: the title follows. Argument: Eager (the position in the list). Scope: a product. --%>
<% if $SilverShopCardPhoto(600) %>
    <img class="silvershop-card__image" src="$SilverShopCardPhoto(600).URL" srcset="$SilverShopCardPhoto(300).URL 300w, $SilverShopCardPhoto(600).URL 600w" sizes="(min-width: 1000px) 310px, (min-width: 620px) 33vw, 50vw" alt="" width="$SilverShopCardPhoto(600).Width" height="$SilverShopCardPhoto(600).Height"<% if not $Eager || $Eager > 4 %> loading="lazy"<% end_if %>>
<% else %>
    <span class="silvershop-card__placeholder"><% include SilverShop/Storefront/Icon Name='box' %></span>
<% end_if %>
