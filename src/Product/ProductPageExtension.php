<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Currency\CurrencyService;
use SilverShop\Forms\VariationForm;
use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\Card\Bundle;
use SilverShop\StorefrontComponents\Card\Measure;
use SilverShop\StorefrontComponents\Card\ProductStatus;
use SilverShop\StorefrontComponents\Card\Stock;
use SilverShop\StorefrontComponents\Card\Swatches;
use SilverShop\StorefrontComponents\View\ComponentsTemplateGlobals;
use SilverStripe\Control\Director;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Middleware\HTTPCacheControlMiddleware;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Extension;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Forms\Form;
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

    /**
     * @var \WeakMap<ProductController, ProductAlertForm|null>|null
     */
    private ?\WeakMap $alertForms = null;

    /**
     * @var list<string>
     */
    private static array $allowed_actions = [
        ProductAlertForm::NAME,
        'SilverShopBundlePrice',
    ];

    protected function onAfterInit(): void
    {
        if (!ProductPart::isEnabled()) {
            return;
        }
        // Core's form would look up the values of each variation for its own script, one query each. The part has
        // them already, and takes core's list out of the form.
        Config::modify()->set(VariationForm::class, 'include_json', false);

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
     * State ('for-sale', 'sold-out' or 'not-for-sale'), HasPrice, Price, IsFrom (there are higher prices too), Unit
     * (what the price is for, like kg), OldPrice (or null) and HasOldPrices (also after a choice), Images, Code,
     * HasNoDates (a course without a date to come) and Data (for search engines, or null).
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
     * Whether a module is there with the template that a block shows as it is.
     */
    public function SilverShopProductHasTemplate(string $template): bool
    {
        return ProductBlocks::isTemplate($template);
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
            // The module's markup has an ID, and here it is more than once on the page.
            $food = str_replace('food-information-title', 'food-information-title-' . $variation->ID, $food);
            $list->push(ArrayData::create([
                'Name' => $choices->nameOf($row['values']),
                'HTML' => DBField::create_field('HTMLFragment', $food),
            ]));
        }

        return $list;
    }

    /**
     * What is in the bundle (silvershop-suite/product-bundles): Contents and Choices, whether it is cheaper than the
     * same products one by one (HasSavings) and what those cost (Separately, empty while that depends on the choice).
     * See {@see ProductBundle}. Null for another product.
     */
    public function SilverShopProductBundle(): ?ArrayData
    {
        /** @var Product $product */
        $product = $this->getOwner()->data();
        $bundle = ProductBundle::of($product);

        return $bundle ? ArrayData::create([
            'Contents' => $bundle->contents(),
            'Choices' => $bundle->choices(),
            'Separately' => $bundle->price()['separately'],
            'HasSavings' => $bundle->hasSavings(),
        ]) : null;
    }

    /**
     * For the script: what the bundle costs with the choices in the address, worked out as in the cart. Any visitor
     * may ask, also from a cached page: it changes nothing.
     */
    public function SilverShopBundlePrice(HTTPRequest $request): HTTPResponse
    {
        $product = $this->getOwner()->data();
        $bundle = ProductPart::isEnabled() && $product instanceof Product ? ProductBundle::of($product) : null;
        if (!$bundle) {
            return $this->getOwner()->httpError(404);
        }
        HTTPCacheControlMiddleware::singleton()->disableCache(true);
        $price = (string) json_encode($bundle->price($request->getVars()), JSON_UNESCAPED_UNICODE);

        return HTTPResponse::create($price)->addHeader('Content-Type', 'application/json; charset=utf-8');
    }

    /**
     * To be told when a product, size or date that is sold out can be ordered again (silvershop-suite/stock-alerts).
     * Null when nothing is.
     */
    public function SilverShopProductAlert(): ?ProductAlertForm
    {
        $form = $this->SilverShopAlertForm();

        return $form?->hasSoldOut() && $this->SilverShopProduct()->State !== self::NOT_FOR_SALE ? $form : null;
    }

    /**
     * The same form, also for who sends it when it is just back.
     */
    public function SilverShopAlertForm(): ?ProductAlertForm
    {
        $page = $this->getOwner();
        $this->alertForms ??= new \WeakMap();
        if (!isset($this->alertForms[$page]) && ProductPart::isEnabled() && ProductAlertForm::isAvailable($page)) {
            $this->alertForms[$page] = ProductAlertForm::create($page);
        }

        return $this->alertForms[$page] ?? null;
    }

    /**
     * The forms of silvershop-suite/reviews are far down the page, and the module goes back to the top of it after
     * sending. A browser keeps the last part of the address it sent to, so this brings it to the form with the answer.
     */
    protected function updateReviewForm(Form $form): void
    {
        $this->answerAtForm($form);
    }

    protected function updateQuestionForm(Form $form): void
    {
        $this->answerAtForm($form);
    }

    private function answerAtForm(Form $form): void
    {
        if (ProductPart::isEnabled()) {
            $form->setFormAction($form->FormAction() . '#' . $form->FormName());
        }
    }

    private function describe(): ArrayData
    {
        /** @var Product $product */
        $product = $this->getOwner()->data();
        // First: it shares the variations with the card.
        $allChoices = ProductChoices::of($product);
        $card = $product->SilverShopCard();
        $choices = $allChoices->areDates() || is_a($this->getOwner()->getFormClass(), VariationForm::class, true)
            ? $allChoices
            : null;

        $state = match (true) {
            $card->Badge !== null => self::SOLD_OUT,
            !$card->CanPurchase, $choices && !$choices->exist() => self::NOT_FOR_SALE,
            default => self::FOR_SALE,
        };
        $hasPrice = $card->HasPrice && !($state === self::FOR_SALE && $product->getField('VariableAmount'));
        $price = $choices?->exist() ? ProductChoices::price($choices->lowestPrice()) : $card->Price;
        $highest = match (true) {
            (bool) $choices?->exist() => ProductChoices::price($choices->highestPrice()),
            Bundle::of($product) !== null => ProductChoices::price(Bundle::of($product)->price()['highest']),
            default => $price,
        };
        $oldPrice = ProductBundle::of($product)?->hasPricedChoices()
            // The price includes what is chosen, the old one doesn't.
            ? null
            : ProductStatus::of($choices?->onlyVariation() ?? $product)->oldPrice();

        return ArrayData::create([
            'State' => $state,
            // Who gives a voucher says the amount: the form asks for it.
            'HasPrice' => $hasPrice,
            'Price' => $price,
            'IsFrom' => $choices?->exist() ? $choices->hasPriceRange() : $card->IsFrom,
            'Unit' => (string) Measure::of($product)?->unit,
            'OldPrice' => $oldPrice === null ? null : ProductChoices::price($oldPrice),
            'HasOldPrices' => $oldPrice !== null || $choices?->hasOldPrices(),
            'Images' => ProductImages::of($product)->list(),
            'Code' => (string) ($choices?->onlyVariation()?->InternalItemID ?: $product->InternalItemID),
            'HasNoDates' => $allChoices->areDates() && !$allChoices->exist(),
            'Data' => $this->structuredData(
                $product,
                $hasPrice && $state !== self::NOT_FOR_SALE
                    ? $this->offer($product, $state, [$price, $highest], count($choices?->variations() ?? []))
                    : null
            ),
        ]);
    }

    /**
     * One product with everything about it. The reviews module has a second one with only its rating: that isn't shown.
     */
    private function structuredData(Product $product, ?ArrayData $offer): ?ArrayData
    {
        $rating = $product->SilverShopRating();
        if (
            (!$offer && !$rating)
            || !ProductPart::config()->get('structured_data')
            || ComponentsTemplateGlobals::moduleExists('silvershop-suite/seo')
        ) {
            return null;
        }

        $images = ArrayList::create();
        foreach (ProductImages::of($product)->list() as $image) {
            if (!$image->Video) {
                $images->push(ArrayData::create(['URL' => $image->Image->FitMax(1200, 1200)->getAbsoluteURL()]));
            }
        }

        return ArrayData::create([
            'URL' => Director::absoluteURL((string) $product->Link()),
            'Images' => $images,
            'Description' => $product->MetaDescription ?: $product->dbObject('Content')->Summary(60),
            'Offer' => $offer,
            'Rating' => $rating,
        ]);
    }

    /**
     * @param array{DBCurrency, DBCurrency} $prices the lowest and the highest
     * @param int $count the variations or dates to choose from; 0 when there aren't any to count, like for a bundle
     */
    private function offer(Product $product, string $state, array $prices, int $count): ArrayData
    {
        [$price, $highest] = $prices;
        $hasRange = $price->getValue() < $highest->getValue();

        return ArrayData::create([
            'Currency' => Injector::inst()->get(CurrencyService::class)->getActiveCurrency(),
            'Price' => number_format((float) $price->getValue(), 2, '.', ''),
            'HighestPrice' => $hasRange ? number_format((float) $highest->getValue(), 2, '.', '') : '',
            'Count' => $hasRange ? $count : 0,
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
