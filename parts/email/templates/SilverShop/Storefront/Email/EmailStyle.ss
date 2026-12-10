<%-- Only what can't be on the elements: small screens, dark mode and Outlook on Windows. The email also has to be right without
     this: Gmail leaves it out for some addresses. --%><style>
:root { color-scheme: light dark; supported-color-schemes: light dark; }
body, table, td, p, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
table, td { mso-table-lspace: 0; mso-table-rspace: 0; }
@media only screen and (max-width: 520px) {
  .silvershop-outer { padding: 0 !important; }
  .silvershop-card { border-left: 0 !important; border-right: 0 !important; border-radius: 0 !important; }
  .silvershop-pad, .silvershop-box { padding-left: 16px !important; padding-right: 16px !important; }
  .silvershop-button { width: 100% !important; }
  .silvershop-button a { display: block !important; }
  .silvershop-mark { display: block !important; padding: 0 0 16px !important; }
  .silvershop-mark-text { display: block !important; }
}
@media (prefers-color-scheme: dark) {
  .silvershop-canvas { background-color: #111111 !important; }
  .silvershop-card { background-color: #1c1c1e !important; border-color: #3a3a3c !important; }
  .silvershop-tint { background-color: #28282b !important; }
  .silvershop-line, .silvershop-frame { border-color: #48484a !important; }
  .silvershop-ink { color: #f2f2f2 !important; }
  .silvershop-muted { color: #b9b9be !important; }
  .silvershop-link { color: $SilverShopEmailColour('dark-link') !important; }
  .silvershop-number { border-color: #8e8e93 !important; color: #f2f2f2 !important; }
  .silvershop-good { color: #7fd6a4 !important; border-color: #7fd6a4 !important; background-color: #1e3328 !important; }
  .silvershop-button { background-color: $SilverShopEmailColour('dark-button') !important; }
  .silvershop-button a { color: $SilverShopEmailColour('dark-button-ink') !important; }
  .silvershop-logo { background-color: #ffffff !important; border-radius: 4px; padding: 6px 8px; }
}
</style>
<!--[if mso]><style>td, p, a, h1, h2, span { font-family: Arial, sans-serif !important; }</style><![endif]-->
