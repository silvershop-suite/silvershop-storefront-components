<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverShop\Forms\AddProductForm;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\View\TemplateGlobalProvider;
use SilverStripe\View\ViewLayerData;

/**
 * The product card: settings. A shared block without a switch of its own: the parts that list products use it, and a
 * site can use it in its own templates (`SilverShop/Storefront/Card/ProductGrid`).
 *
 * silvershop-suite/card-cache keeps these cards when its `card_template` is {@see self::TEMPLATE}; without that the
 * cards are built on every page.
 */
class CardPart implements TemplateGlobalProvider
{
    use Configurable;

    /**
     * The card, for silvershop-suite/card-cache's `card_template`.
     */
    public const TEMPLATE = 'SilverShop/Storefront/Card/ProductCard';

    /**
     * Raised when the card's templates change, so the cards that card-cache keeps are built again.
     */
    public const TEMPLATE_VERSION = 1;

    public const BADGE = 'badge';

    public const LINE = 'line';

    /**
     * Load the card's stylesheet where cards are shown.
     */
    private static bool $css = true;

    /**
     * "Add to cart" or "Choose options" on the card.
     */
    private static bool $show_button = true;

    /**
     * Product forms without anything to choose. A product with another form gets "Choose options": variations, bundles,
     * personalisation, courses.
     *
     * @var array<class-string>
     */
    private static array $plain_forms = [AddProductForm::class];

    /**
     * Product types that need a choice although they use a plain form, with their subclasses.
     *
     * @var array<class-string|string>
     */
    private static array $choice_products = ['SilverShop\Discounts\Page\GiftVoucherProduct'];

    /**
     * What the card says about a product ({@see ProductStatus}), each from its own module: `badge` on the photo (only
     * the first that is true, in this order), `line` under the price, or false for nothing.
     *
     * @var array<string, string|false|null>
     */
    private static array $facts = [
        ProductStatus::SOLD_OUT => self::BADGE,
        ProductStatus::MADE_TO_ORDER => self::BADGE,
        ProductStatus::LOW_STOCK => self::BADGE,
        ProductStatus::SALE => self::BADGE,
        ProductStatus::PICKUP_ONLY => self::LINE,
        ProductStatus::DIGITAL => false,
    ];

    /**
     * Colour dots on a card (silvershop-suite/colors), at most; "+2" for the rest.
     */
    private static int $max_colours = 5;

    /**
     * Say how many are left from this number down, on the product page and the card, with silvershop/stock. 0: never,
     * because not every shop wants to show its stock.
     */
    private static int $low_stock_threshold = 0;

    /**
     * Show the old price, crossed out, of a product that is on sale, on the product page and the card. Off, because the
     * law may ask for another price: in the EU the lowest one of the last 30 days, and the shop doesn't keep those.
     */
    private static bool $show_old_price = false;

    /**
     * @return array<string, string>
     */
    public static function get_template_global_variables(): array
    {
        return [
            'SilverShopCardPart' => 'templateSettings',
            'SilverShopCards' => 'cards',
        ];
    }

    /**
     * CSS (load the stylesheet) and Cache (card-cache keeps these cards).
     */
    public static function templateSettings(): ArrayData
    {
        return ArrayData::create([
            'CSS' => (bool) static::config()->get('css'),
            'Cache' => CardList::isCached(),
        ]);
    }

    /**
     * The products of a list with what their cards need, asked once for all of them ({@see CardList}).
     *
     * @param iterable<mixed>|null $products
     * @return ArrayList<\SilverShop\Page\Product>
     */
    public static function cards(?iterable $products = null): ArrayList
    {
        // From a template the list comes wrapped.
        if ($products instanceof ViewLayerData) {
            $products = $products->getRawDataValue('Me');
        }

        return CardList::of(is_iterable($products) ? $products : null);
    }
}
