<%-- The same email in plain text, from the same data. Silverstripe takes out the tags and makes one empty line of several; an h2
     becomes capitals and spaces at the start of a line disappear. --%>
$Title

$Intro

<%t SilverShop\Storefront.ConfirmationNumber "Order number" %>: $Order.Reference
<% if $Placed %><%t SilverShop\Storefront.ConfirmationDate "Ordered on" %>: $Placed<% end_if %>

<% if $Downloads %>
    <h2><%t SilverShop\Storefront.Downloads "Downloads" %></h2>
    <% loop $Downloads %>$Title: $Link
    <% end_loop %>
<% end_if %>

<% if not $IsShort && $Steps %>
    <h2><%t SilverShop\Storefront.EmailNext "What happens next" %></h2>
    <% loop $Steps %>{$Pos}. $Text
    <% end_loop %>
<% end_if %>

<% if $OrderLink %><%t SilverShop\Storefront.ConfirmationView "View the order" %>: $OrderLink<% end_if %>

<% if not $IsShort %>
<h2><%t SilverShop\Storefront.OrderSummary "Order summary" %> ($CountLabel)</h2>
<% loop $Lines %>
    $Title: $Total
    <% loop $Details %>$Text<% if not $IsLast %><br><% end_if %><% end_loop %>

<% end_loop %>
<% loop $Totals %>$Label: $Amount
<% end_loop %>
<%t SilverShop\Model\Order.Total "Total" %><% if $TaxNote %> ($TaxNote)<% end_if %>: $Total
<% loop $PaymentAmounts %>$Label<% if $Note %> ($Note)<% end_if %>: $Amount
<% end_loop %>

<% if $Rows %>
    <h2><%t SilverShop\Storefront.ConfirmationDetails "Details" %></h2>
    <% loop $Rows %>
        $Label:
        <% loop $Texts %>$Text<br><% end_loop %><% if $Link %><% if $LinkTitle %>$LinkTitle: <% end_if %>$Link<% end_if %>

    <% end_loop %>
<% end_if %>

$PlainShopText

<% if $Returns || $Shop.Terms %>
    <h2>$ReturnsTitle</h2>
    <% if $Returns %><% with $Returns %>$First<% loop $Others %><br>$Text<% end_loop %><% if $Link %><br>$LinkTitle: $Link<% end_if %><% end_with %><% end_if %>
    <% if $Shop.Terms %><% with $Shop.Terms %>$Title: $Link<% end_with %><% end_if %>
<% end_if %>
<% end_if %>

<% if $Shop.Email || $Shop.Phone %>
    <h2><%t SilverShop\Storefront.EmailQuestions "Questions" %></h2>
    $Shop.Questions
<% end_if %>

<% include SilverShop/Storefront/Email/EmailExtraPlain %>

--
$Shop.Name<% if $Shop.LegalName %><br>$Shop.LegalName<% end_if %><% if $Shop.Address %><br>$Shop.Address<% end_if %><% if $Shop.Numbers %><br>$Shop.Numbers<% end_if %>
$Shop.Link
