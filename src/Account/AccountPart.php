<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Account;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\View\SSViewer;

/**
 * The account part: the customer's orders, one order (also a guest's, on core's `checkout/order` page), addresses,
 * details and password, and the pages of modules inside the same frame. Settings and the on/off switch.
 *
 * A site turns it on by listing {@see self::THEME} in SSViewer.themes; nothing is loaded or changed before that. Core
 * keeps deciding who may see an order, and keeps paying, cancelling and saving.
 */
class AccountPart
{
    use Configurable;

    /**
     * Theme set that carries the account page templates.
     */
    public const THEME = 'silvershop-suite/storefront-components:/parts/account';

    /**
     * Null: on when {@see self::THEME} is listed in SSViewer.themes. True/false forces it.
     */
    private static ?bool $enabled = null;

    /**
     * Load this part's stylesheet (and the checkout's, whose order lines, details and payment methods it shares).
     */
    private static bool $css = true;

    /**
     * Load the checkout's script: it sends a form once and takes the focus to the errors. Without it everything works.
     */
    private static bool $js = true;

    /**
     * Orders per page in the list.
     */
    private static int $orders_per_page = 10;

    /**
     * What the customer can change in the details form: fields of the Member. Every other field that a module adds to
     * the Member is left out of the form, so it can't be saved through it either.
     *
     * @var array<int, string>
     */
    private static array $profile_fields = ['FirstName', 'Surname', 'Email'];

    /**
     * A new email address only with the current password, and a message to the old address afterwards.
     */
    private static bool $email_needs_password = true;

    /**
     * A line under the details with how to ask for a copy of the data or to have the account removed (the shop's
     * contact email). False leaves it out.
     */
    private static bool $privacy_line = true;

    /**
     * The menu, by name. The orders, addresses and details are the part's own; a module adds its page with its own
     * settings file. The name is the action of the account page (`account/wishlist`), unless `action` says otherwise.
     *
     * - `sort`: the order in the menu, from low to high. Log out always comes last.
     * - `title`: a translation key (or a text).
     * - `icon`: the name of the icon before the title (SilverShop/Storefront/Icon).
     * - `anchor`: a place on the action's page (`orders` → `account#orders`); such an item is never the current one.
     * - `count`: a method of the account view whose number shows beside the title, also when it is 0.
     * - `heading`, `eyebrow`: for a module's page, its heading (default: the title) and the small line above it.
     * - `when`: optional, a method of the account page that must have a value: a module that isn't installed doesn't
     *   have it, so its item is left out.
     * - `template`: for a module's page: the module's action still decides who may see what and what there is; its
     *   answer is shown with this template inside the frame. Without a template the module's page stays its own.
     *
     * A site changes a value, or leaves an item out with false.
     *
     * @var array<string, array<string, int|string>|false|null>
     */
    private static array $menu = [
        'dashboard' => [
            'sort' => 10,
            'action' => 'index',
            'title' => 'SilverShop\\Storefront.Dashboard',
            'icon' => 'grid',
        ],
        'orders' => [
            'sort' => 15,
            'action' => 'index',
            'anchor' => 'orders',
            'title' => 'SilverShop\\Page\\AccountPage.PastOrders',
            'icon' => 'box',
            'count' => 'OrderCount',
        ],
        'addresses' => [
            'sort' => 20,
            'action' => 'addressbook',
            'title' => 'SilverShop\\Page\\AccountPage.AddressBook',
            'icon' => 'map-pin',
            'count' => 'AddressCount',
        ],
        // silvershop-suite/wishlist, with its own lists, buttons and sharing
        'wishlist' => [
            'sort' => 40,
            'when' => 'WishlistLink',
            'title' => 'SilverShop\\Storefront.Wishlist',
            'icon' => 'heart',
            'count' => 'WishlistCount',
            'eyebrow' => 'SilverShop\\Storefront.SavedForLater',
            'template' => 'SilverShop/Storefront/Account/AccountWishlist',
        ],
        // silvershop-suite/stock-alerts
        'alerts' => [
            'sort' => 50,
            'when' => 'StockAlertsAccountLink',
            'title' => 'SilverShop\\Storefront.MyAlerts',
            'icon' => 'bell',
            'count' => 'AlertCount',
            'heading' => 'SilverShop\\Storefront.AccountAlerts',
            'eyebrow' => 'SilverShop\\Storefront.Notifications',
            'template' => 'SilverShop/Storefront/Account/AccountAlerts',
        ],
        // silvershop-suite/newsletter: its form sits on the profile page
        'newsletter' => [
            'sort' => 55,
            'action' => 'editprofile',
            'anchor' => 'newsletter',
            'when' => 'NewsletterPreferencesForm',
            'title' => 'SilverShop\\Storefront.EmailPreferences',
            'icon' => 'mail',
        ],
        'profile' => [
            'sort' => 60,
            'action' => 'editprofile',
            'title' => 'SilverShop\\Storefront.ProfileSettings',
            'icon' => 'settings',
        ],
    ];

    /**
     * What modules and the site show, by name, in these places: `above-orders` and `below-orders` (the list of
     * orders), `order-head` (buttons beside the order's number: the invoice), `order-top` (what the customer can do
     * now: follow the parcel, pick up), `order-sections` (under the
     * order's details), `order-actions` (before cancelling) and `profile` (under the details form). See
     * {@see \SilverShop\StorefrontComponents\View\Blocks} for `place`, `sort`, `template` and `when`. In an order's
     * places `when` is asked of the account page and else of the order, in the others of the page and else of the
     * customer. A block's template has the account page (or the checkout page, for a guest) as its scope, with
     * `$Order` and `$SilverShopOrder` on an order's page and `$CurrentMember` everywhere.
     *
     * @var array<string, array{place: string, sort?: int, template: string, when?: string}|false|null>
     */
    private static array $blocks = [
        // silvershop-suite/shipping-labels (also with shipping-myparcel)
        'tracking' => [
            'place' => 'order-top',
            'sort' => 10,
            'when' => 'TrackingNumber',
            'template' => 'SilverShop/Storefront/Order/OrderTracking',
        ],
        // silvershop-suite/click-and-collect
        'pickup' => [
            'place' => 'order-top',
            'sort' => 20,
            'when' => 'IsPickup',
            'template' => 'SilverShop/Storefront/Order/OrderPickup',
        ],
        // silvershop-suite/invoicing
        'invoices' => [
            'place' => 'order-head',
            'sort' => 10,
            'when' => 'CustomerInvoices',
            'template' => 'SilverShop/Storefront/Order/OrderInvoices',
        ],
        // silvershop-suite/downloads
        'downloads' => [
            'place' => 'order-sections',
            'sort' => 20,
            'when' => 'DownloadLinksForOrder',
            'template' => 'SilverShop/Storefront/Order/OrderDownloads',
        ],
        // silvershop-suite/courses
        'courses' => [
            'place' => 'order-sections',
            'sort' => 30,
            'when' => 'hasCourseItems',
            'template' => 'SilverShop/Storefront/Order/OrderCourses',
        ],
        // silvershop-suite/withdrawal 2.0 or later
        'withdrawal' => [
            'place' => 'order-actions',
            'sort' => 10,
            'when' => 'WithdrawalInfo',
            'template' => 'SilverShop/Storefront/Order/OrderWithdrawal',
        ],
        // silvershop-suite/downloads: everything the customer bought to download
        'all-downloads' => [
            'place' => 'below-orders',
            'sort' => 10,
            'when' => 'AvailableDownloads',
            'template' => 'SilverShop/Storefront/Account/AccountDownloads',
        ],
        // silvershop-suite/newsletter, with its own form
        'newsletter' => [
            'place' => 'profile',
            'sort' => 10,
            'when' => 'NewsletterPreferencesForm',
            'template' => 'SilverShop/Storefront/Account/AccountNewsletter',
        ],
    ];

    public static function isEnabled(): bool
    {
        $enabled = static::config()->get('enabled');

        return $enabled === null ? in_array(self::THEME, SSViewer::get_themes(), true) : (bool) $enabled;
    }
}
