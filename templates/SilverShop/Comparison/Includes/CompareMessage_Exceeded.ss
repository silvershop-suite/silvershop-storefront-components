<%-- Themed "comparison full" message (silvershop/comparison). Returned by the module's
     add action over AJAX when the cap is hit; compare.js lifts it into the tray notice.
     $Count = ProductComparisonPage.max_product_comparisons. --%>
<div class="notice notice--warning compare-tray__notice silvershop-compare-message silvershop-compare-message--exceeded" role="alert">
	<svg class="icon" aria-hidden="true" focusable="false"><use href="#i-alert"/></svg>
	<div class="notice__body">
		<p class="notice__title silvershop-compare-message__heading"><%t SilverShop\Storefront.CompareExceeded "You can compare up to {count} products at a time" count=$Count %></p>
		<p class="silvershop-compare-message__body"><%t SilverShop\Storefront.CompareExceededBody "Remove one from the tray to add another." %></p>
	</div>
</div>
