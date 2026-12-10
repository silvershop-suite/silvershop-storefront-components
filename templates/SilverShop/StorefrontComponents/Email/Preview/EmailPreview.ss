<%-- dev/order-email: a tool for developers, so not in the site's own look and only in English. --%><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Order confirmation email</title>
<style>
* { box-sizing: border-box; }
body { display: flex; flex-wrap: wrap; gap: 24px; margin: 0; padding: 24px; background: #e4e7eb; color: #1c1c1c; font: 15px/1.5 system-ui, sans-serif; }
nav { flex: 1 1 340px; max-width: 460px; }
main { flex: 3 1 480px; min-width: 0; }
h1 { margin: 0 0 8px; font-size: 22px; }
h2 { margin: 24px 0 4px; font-size: 16px; }
p { margin: 0 0 8px; }
ul { margin: 0; padding: 0; list-style: none; }
li { padding: 8px 0; border-top: 1px solid #c3c9d1; }
a { color: #0b57a4; }
li a, .languages a { margin-right: 12px; }
.resize { width: 700px; max-width: 100%; height: calc(100vh - 80px); min-height: 400px; overflow: hidden; resize: horizontal; background: #fff; }
iframe { width: 100%; height: 100%; border: 0; }
</style>
</head>
<body>
<nav aria-label="Emails">
    <h1>Order confirmation email</h1>
    <p>Nothing is sent or saved.</p>
    <% if $IsEnabled %><p>The part is on: the shop sends this email. Colour: $Colour.</p>
    <% else %><p>The part is still off: the shop sends core's own email. Turn it on with <code>$Theme</code> in <code>SSViewer.themes</code>. Colour: $Colour.</p><% end_if %>
    <h2>Every case, with made-up data</h2>
    <p class="languages"><% loop $Languages %><% if $IsCurrent %><strong>$Title</strong> &nbsp;<% else %><a href="$Link">$Title</a><% end_if %><% end_loop %></p>
    <ul><% loop $Cases %><li>$Title<br><% loop $Views %><a href="$Link" target="email">$Title</a><% end_loop %></li><% end_loop %></ul>
    <h2>The last orders of this shop</h2>
    <% if $Orders %><ul><% loop $Orders %><li>$Title<br><% loop $Views %><a href="$Link" target="email">$Title</a><% end_loop %></li><% end_loop %></ul>
    <% else %><p>There are no orders yet.</p><% end_if %>
</nav>
<main>
    <p>Drag the corner at the bottom right to make the window as narrow as a phone.</p>
    <div class="resize"><iframe name="email" title="The email" src="$First"></iframe></div>
</main>
</body>
</html>
