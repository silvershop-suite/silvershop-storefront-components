<%-- The product's image (or the shop's default one), or a tile of the same size. No alt text: the title follows. Argument:
     Eager (the position in the list). Scope: a product. --%>
<% if $Image.FillMax(600,600) %>
    <img class="silvershop-card__image" src="$Image.FillMax(600,600).URL" srcset="$Image.FillMax(300,300).URL 300w, $Image.FillMax(600,600).URL 600w" sizes="(min-width: 1000px) 310px, (min-width: 620px) 33vw, 50vw" alt="" width="600" height="600"<% if not $Eager || $Eager > 4 %> loading="lazy"<% end_if %>>
<% else %>
    <span class="silvershop-card__placeholder"><% include SilverShop/Storefront/Icon Name='box' %></span>
<% end_if %>
