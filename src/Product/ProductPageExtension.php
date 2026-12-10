<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Currency\CurrencyService;
use SilverShop\Forms\VariationForm;
use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\Card\ProductStatus;
use SilverShop\StorefrontComponents\Card\Stock;
use SilverShop\StorefrontComponents\Card\Swatches;
use SilverShop\StorefrontComponents\View\ComponentsTemplateGlobals;
use SilverStripe\Control\Director;
use SilverStripe\Core\Extension;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\FieldType\DBCurrency;
use SilverStripe\ORM\FieldType\DBField;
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
     * State ('for-sale', 'sold-out' or 'not-for-sale'), HasPrice, Price, IsFrom (there are higher prices too), OldPrice
     * (or null) and HasOldPrices (also after a choice), Images, Code and Data (for search engines, or null).
     */
    public function SilverShopProduct(): ArrayData
    {
        $this->pages ??= new \WeakMap();

        return $this->pages[$this->getOwner()] ??= $this->describe();
    }

    /**
     * The blocks of {@see ProductPart} in one place of the page that have something to show: Name and HTML.
     *
     * @return ArrayList<ArrayData>
     */
    public function SilverShopProductBlocks(string $place): ArrayList
    {
        return ProductBlocks::of($this->getOwner())->in($place);
    }

    /**
     * Whether a block is on this page, for a link to it.
     */
    public function SilverShopProductHasBlock(string $name): bool
    {
        return ProductBlocks::of($this->getOwner())->html($name) !== '';
    }

    /**
     * One of the facts of {@see ProductStatus}, for the block of that name: Type, Text and DependsOnChoice. Without a
     * Text it is only true for some of the variations: the script shows it after the choice.
     */
    public function SilverShopProductFact(string $type): ?ArrayData
    {
        if ($this->SilverShopProduct()->State === self::NOT_FOR_SALE) {
            return null;
        }
        /** @var Product $product */
        $product = $this->getOwner()->data();
        $facts = ProductFacts::of($product);
        $text = $facts->onOpening($type);
        $dependsOnChoice = $this->SilverShopProduct()->State === self::FOR_SALE && $facts->dependsOnChoice($type);

        return $text === '' && !$dependsOnChoice ? null : ArrayData::create([
            'Type' => $type,
            'Text' => $text,
            'DependsOnChoice' => $dependsOnChoice,
        ]);
    }

    /**
     * The colours the product is made of (silvershop-suite/colors): Name and Swatch. Empty when the customer chooses a
     * colour: those are in the form.
     *
     * @return ArrayList<ArrayData>
     */
    public function SilverShopProductColours(): ArrayList
    {
        /** @var Product $product */
        $product = $this->getOwner()->data();
        $list = ArrayList::create();
        if (!$product->hasMethod('Colours') || ProductChoices::of($product)->swatches() !== []) {
            return $list;
        }
        $colours = $product->Colours()->toArray();
        $swatches = Swatches::of($colours);
        foreach ($colours as $colour) {
            $list->push(ArrayData::create([
                'Name' => (string) $colour->Value,
                'Swatch' => $swatches[(int) $colour->ID] ?? '',
            ]));
        }

        return $list;
    }

    /**
     * Variations with other ingredients or allergens than the product (silvershop-suite/food-information): Name and
     * HTML, the module's own.
     *
     * @return ArrayList<ArrayData>
     */
    public function SilverShopProductVariationFood(): ArrayList
    {
        /** @var Product $product */
        $product = $this->getOwner()->data();
        $choices = ProductChoices::of($product);
        $list = ArrayList::create();
        foreach ($choices->variations() as $row) {
            $variation = $row['variation'];
            $food = $variation->getField('OwnFoodInformation') && $variation->hasMethod('FoodInformation')
                ? (string) $variation->FoodInformation()
                : '';
            if ($food === '') {
                continue;
            }
            $names = [];
            foreach ($row['values'] as $option => $value) {
                $names[] = (string) $choices->values($option)[$value]->Value;
            }
            // The module's markup has an ID, and here it is more than once on the page.
            $food = str_replace('food-information-title', 'food-information-title-' . $variation->ID, $food);
            $list->push(ArrayData::create([
                'Name' => implode(', ', $names),
                'HTML' => DBField::create_field('HTMLFragment', $food),
            ]));
        }

        return $list;
    }

    private function describe(): ArrayData
    {
        /** @var Product $product */
        $product = $this->getOwner()->data();
        // First: it shares the variations with the card.
        $allChoices = ProductChoices::of($product);
        $card = $product->SilverShopCard();
        $choices = is_a($this->getOwner()->getFormClass(), VariationForm::class, true)
            ? $allChoices
            : null;

        $state = match (true) {
            $card->Badge !== null => self::SOLD_OUT,
            !$card->CanPurchase, $choices && !$choices->exist() => self::NOT_FOR_SALE,
            default => self::FOR_SALE,
        };
        $hasPrice = $card->HasPrice && !($state === self::FOR_SALE && $product->getField('VariableAmount'));
        $price = $choices?->exist() ? ProductChoices::price($choices->lowestPrice()) : $card->Price;
        $highest = $choices?->exist() ? ProductChoices::price($choices->highestPrice()) : $price;
        $oldPrice = ProductStatus::of($choices?->onlyVariation() ?? $product)->oldPrice();

        return ArrayData::create([
            'State' => $state,
            // Who gives a voucher says the amount: the form asks for it.
            'HasPrice' => $hasPrice,
            'Price' => $price,
            'IsFrom' => $choices?->exist() ? $choices->hasPriceRange() : $card->IsFrom,
            'OldPrice' => $oldPrice === null ? null : ProductChoices::price($oldPrice),
            'HasOldPrices' => $oldPrice !== null || $choices?->hasOldPrices(),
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
