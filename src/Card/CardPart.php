<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverShop\Forms\AddProductForm;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Model\ArrayData;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * The product card: settings. A shared block without a switch of its own: the parts that list products use it, and a
 * site can use it in its own templates (`SilverShop/Storefront/Card/ProductGrid`).
 */
class CardPart implements TemplateGlobalProvider
{
    use Configurable;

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
     * Say how many are left from this number down, on the product page, with silvershop/stock. 0: never, because not
     * every shop wants to show its stock.
     */
    private static int $low_stock_threshold = 0;

    /**
     * Show the old price, crossed out, of a product that is on sale, on the product page. Off, because the law may ask
     * for another price: in the EU the lowest one of the last 30 days, and the shop doesn't keep those.
     */
    private static bool $show_old_price = false;

    /**
     * @return array<string, string>
     */
    public static function get_template_global_variables(): array
    {
        return [
            'SilverShopCardPart' => 'templateSettings',
        ];
    }

    public static function templateSettings(): ArrayData
    {
        return ArrayData::create([
            'CSS' => (bool) static::config()->get('css'),
        ]);
    }
}
