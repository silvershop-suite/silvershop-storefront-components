<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Currency\CurrencyService;
use SilverShop\Forms\VariationForm;
use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\Card\Stock;
use SilverShop\StorefrontComponents\View\ComponentsTemplateGlobals;
use SilverStripe\Control\Director;
use SilverStripe\Core\Extension;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\FieldType\DBCurrency;
use SilverStripe\View\Requirements;

/**
 * The product page: what it shows besides the product's own title and text, worked out once. Nothing here is about the
 * visitor, so the page can be cached. The price and "Sold out" are those of the product card.
 *
 * @extends Extension<ProductController&static>
 */
class ProductPageExtension extends Extension
{
    public const FOR_SALE = 'for-sale';

    public const SOLD_OUT = 'sold-out';

    public const NOT_FOR_SALE = 'not-for-sale';

    private const MODULE = 'silvershop-suite/storefront-components:';

    /**
     * Per page: all controllers share one extension object.
     *
     * @var \WeakMap<ProductController, ArrayData>|null
     */
    private ?\WeakMap $pages = null;

    protected function onAfterInit(): void
    {
        if (!ProductPart::isEnabled()) {
            return;
        }

        if (ProductPart::config()->get('css')) {
            Requirements::css(self::MODULE . 'parts/base/client/base.css');
            Requirements::css(self::MODULE . 'parts/product/client/product.css');
        }
        if (ProductPart::config()->get('js')) {
            Requirements::javascript(self::MODULE . 'parts/base/client/sticky.js', ['type' => 'module']);
            Requirements::javascript(self::MODULE . 'parts/product/client/product.js', ['type' => 'module']);
        }
    }

    /**
     * State ('for-sale', 'sold-out' or 'not-for-sale'), HasPrice, Price, IsFrom (there are higher prices too), Images,
     * Code and Data (for search engines, or null).
     */
    public function SilverShopProduct(): ArrayData
    {
        $this->pages ??= new \WeakMap();

        return $this->pages[$this->getOwner()] ??= $this->describe();
    }

    private function describe(): ArrayData
    {
        /** @var Product $product */
        $product = $this->getOwner()->data();
        $card = $product->SilverShopCard();
        $choices = is_a($this->getOwner()->getFormClass(), VariationForm::class, true)
            ? ProductChoices::of($product)
            : null;

        $state = match (true) {
            $card->Badge !== null => self::SOLD_OUT,
            !$card->CanPurchase, $choices && !$choices->exist() => self::NOT_FOR_SALE,
            default => self::FOR_SALE,
        };
        $hasPrice = $card->HasPrice && !($state === self::FOR_SALE && $product->getField('VariableAmount'));
        $price = $choices?->exist() ? ProductChoices::price($choices->lowestPrice()) : $card->Price;
        $highest = $choices?->exist() ? ProductChoices::price($choices->highestPrice()) : $price;

        return ArrayData::create([
            'State' => $state,
            // Who gives a voucher says the amount: the form asks for it.
            'HasPrice' => $hasPrice,
            'Price' => $price,
            'IsFrom' => $choices?->exist() ? $choices->hasPriceRange() : $card->IsFrom,
            'Images' => ProductImages::of($product)->list(),
            'Code' => (string) ($choices?->onlyVariation()?->InternalItemID ?: $product->InternalItemID),
            'Data' => $hasPrice && $state !== self::NOT_FOR_SALE
                ? $this->structuredData($product, $state, $price, $highest)
                : null,
        ]);
    }

    private function structuredData(Product $product, string $state, DBCurrency $price, DBCurrency $highest): ?ArrayData
    {
        if (
            !ProductPart::config()->get('structured_data')
            || ComponentsTemplateGlobals::moduleExists('silvershop-suite/seo')
        ) {
            return null;
        }

        $images = ArrayList::create();
        foreach (ProductImages::of($product)->list() as $image) {
            $images->push(ArrayData::create(['URL' => $image->Image->FitMax(1200, 1200)->getAbsoluteURL()]));
        }

        return ArrayData::create([
            'URL' => Director::absoluteURL((string) $product->Link()),
            'Images' => $images,
            'Description' => $product->MetaDescription ?: $product->dbObject('Content')->Summary(60),
            'Currency' => Injector::inst()->get(CurrencyService::class)->getActiveCurrency(),
            'Price' => number_format((float) $price->getValue(), 2, '.', ''),
            'HighestPrice' => $price->getValue() < $highest->getValue()
                ? number_format((float) $highest->getValue(), 2, '.', '')
                : '',
            // Only what the stock says: a shop that doesn't keep it makes no promise.
            'Availability' => match (true) {
                $state === self::SOLD_OUT => 'SoldOut',
                $this->isInStock($product) => 'InStock',
                default => '',
            },
        ]);
    }

    private function isInStock(Product $product): bool
    {
        $variations = array_column(ProductChoices::of($product)->variations(), 'variation');
        foreach ($variations ?: [$product] as $buyable) {
            if (Stock::isInStock($buyable)) {
                return true;
            }
        }

        return false;
    }
}
