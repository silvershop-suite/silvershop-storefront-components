<%-- The confirmation email, and the short one when the money arrives later ($IsShort). Every part is an include; those in the card are
     table rows. Styles are on the elements, by name: see SilverShop\StorefrontComponents\Email\EmailStyles. Scope of all parts:
     SilverShop\StorefrontComponents\Email\OrderEmail. --%><!DOCTYPE html>
<html lang="$Language" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<meta name="format-detection" content="telephone=no, date=no, address=no, email=no">
<meta name="x-apple-disable-message-reformatting">
<title>$DocumentTitle</title>
<!--[if mso]><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml><![endif]-->
<% include SilverShop/Storefront/Email/EmailStyle %>
</head>
<body class="silvershop-canvas" style="$SilverShopEmailStyle('body')">
<div style="$SilverShopEmailStyle('preview')">$Preview&#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; &#8199;&#847; </div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f2f2f2" lang="$Language" class="silvershop-canvas" style="$SilverShopEmailStyle('canvas')"><tr><td class="silvershop-outer" align="center" style="$SilverShopEmailStyle('outer')">
<!--[if mso]><table role="presentation" width="600" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" align="center" bgcolor="#ffffff" class="silvershop-card" style="$SilverShopEmailStyle('card')">
<% include SilverShop/Storefront/Email/EmailHeader %>
<% include SilverShop/Storefront/Email/EmailHead %>
<% if $Downloads %><% include SilverShop/Storefront/Email/EmailDownloads %><% end_if %>
<% if not $IsShort && $Steps %><% include SilverShop/Storefront/Email/EmailSteps %><% end_if %>
<% if $OrderLink %><% include SilverShop/Storefront/Email/EmailButton %><% end_if %>
<% if not $IsShort %><% include SilverShop/Storefront/Email/EmailOrder %>
<% if $Rows %><% include SilverShop/Storefront/Email/EmailDetails %><% end_if %>
<% if $ShopText %><% include SilverShop/Storefront/Email/EmailShopText %><% end_if %>
<% if $Returns || $Shop.Terms %><% include SilverShop/Storefront/Email/EmailReturns %><% end_if %><% end_if %>
<% if $Shop.Email || $Shop.Phone %><% include SilverShop/Storefront/Email/EmailQuestions %><% end_if %>
<% include SilverShop/Storefront/Email/EmailExtra %>
<tr><td style="$SilverShopEmailStyle('end')">&nbsp;</td></tr>
<% include SilverShop/Storefront/Email/EmailFooter %>
</table>
<!--[if mso]></td></tr></table><![endif]-->
</td></tr></table>
</body>
</html>
