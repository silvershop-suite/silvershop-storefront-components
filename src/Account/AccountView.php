<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Account;

use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\Page\AccountPageController;
use SilverShop\StorefrontComponents\Email\EmailShop;
use SilverShop\StorefrontComponents\Form\FormErrors;
use SilverShop\StorefrontComponents\Order\OrderPageView;
use SilverShop\StorefrontComponents\View\Blocks;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Convert;
use SilverStripe\Forms\Form;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\PaginatedList;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\Security\Member;
use SilverStripe\Security\Security;

/**
 * The account page in words for the templates: which page of the account this is, the menu, the orders, the
 * addresses, the forms and the places for modules. `$SilverShopAccount` on the account page.
 */
class AccountView extends ModelData
{
    private ?OrderPageView $order = null;

    private ?Address $editing = null;

    /**
     * @var array{Title: string, HTML: DBHTMLText}|null
     */
    private ?array $module = null;

    private ArrayData|false|null $message = null;

    private ?PaginatedList $pages = null;

    private ?Blocks $blocks = null;

    /**
     * @var array<string, Form> by name, each made once
     */
    private array $forms = [];

    public function __construct(private readonly AccountPageController $page)
    {
        parent::__construct();
    }

    public function setOrder(Order $order): static
    {
        $this->order = OrderPageView::create($order, $this->page);

        return $this;
    }

    public function setEditing(?Address $address): static
    {
        $this->editing = $address;

        return $this;
    }

    public function Editing(): ?Address
    {
        return $this->editing;
    }

    public function setModule(string $title, DBHTMLText $html, string $eyebrow = ''): static
    {
        $this->module = ['Title' => $title, 'HTML' => $html, 'Eyebrow' => $eyebrow];

        return $this;
    }

    /**
     * orders, order, addresses, profile or module.
     */
    public function Section(): string
    {
        return match (true) {
            $this->order !== null => 'order',
            $this->module !== null => 'module',
            default => match ($this->action()) {
                'addressbook', 'editaddress' => 'addresses',
                'editprofile' => 'profile',
                default => 'orders',
            },
        };
    }

    /**
     * The page's heading: the page's own title on the first page.
     */
    public function Title(): string
    {
        return html_entity_decode(match ($this->Section()) {
            'order' => $this->order?->Title() ?? '',
            'module' => $this->module['Title'] ?? '',
            'addresses' => $this->editing
                ? _t('SilverShop\\Storefront.AccountEditAddress', 'Change address')
                : _t('SilverShop\\Page\\AccountPage.AddressBook', 'Address Book'),
            'profile' => _t('SilverShop\\Storefront.ProfileSettings', 'Profile &amp; settings'),
            default => (string) $this->page->getTitle(),
        });
    }

    /**
     * The page's own text, on the first page.
     */
    public function PageContent(): ?DBHTMLText
    {
        $content = $this->page->data()->dbObject('Content');

        $hasText = $content instanceof DBHTMLText && trim(strip_tags((string) $content->getValue())) !== '';

        return $hasText ? $content : null;
    }

    public function Order(): ?OrderPageView
    {
        return $this->order;
    }

    public function ModuleHTML(): ?DBHTMLText
    {
        return $this->module['HTML'] ?? null;
    }

    /**
     * The menu: Name, Title, Link, IsCurrent, and Count when the item HasCount, in the order of
     * {@see AccountPart::$menu}.
     *
     * @return ArrayList<ArrayData>
     */
    public function Menu(): ArrayList
    {
        $current = match ($this->action()) {
            '' => 'index',
            'editaddress' => 'addressbook',
            default => $this->action(),
        };
        $menu = ArrayList::create();
        foreach (self::menuItems($this->page) as $name => $item) {
            $action = (string) ($item['action'] ?? $name);
            $anchor = (string) ($item['anchor'] ?? '');
            $link = $action === 'index' ? $this->page->Link() : $this->page->Link($action);
            $count = (string) ($item['count'] ?? '');
            $hasCount = $count !== '' && $this->hasMethod($count);
            $menu->push(ArrayData::create([
                'Name' => $name,
                'Title' => self::itemTitle($name, $item),
                'Icon' => (string) ($item['icon'] ?? ''),
                'HasCount' => $hasCount,
                'Count' => $hasCount ? (int) $this->$count() : 0,
                'Link' => $anchor === '' ? $link : $link . '#' . $anchor,
                'IsCurrent' => $anchor === '' && $action === $current,
            ]));
        }

        return $menu;
    }

    /**
     * The customer, for the card under the menu and the greeting.
     */
    public function Member(): ?Member
    {
        $member = Security::getCurrentUser();

        return $member instanceof Member ? $member : null;
    }

    /**
     * "Welcome back, Ada".
     */
    public function Greeting(): string
    {
        return _t('SilverShop\\Storefront.Greeting', 'Welcome back, {Name}', [
            'Name' => (string) ($this->Member()?->FirstName ?: $this->Member()?->getName()),
        ]);
    }

    /**
     * Month and year the customer's account was made, in the visitor's language.
     */
    public function MemberSince(): string
    {
        $created = (string) $this->Member()?->Created;
        if ($created === '') {
            return '';
        }
        /** @var \SilverStripe\ORM\FieldType\DBDatetime $date */
        $date = DBField::create_field('Datetime', $created);

        return (string) $date->Format('LLLL y');
    }

    public function OrderCount(): int
    {
        return (int) $this->Pages()->getTotalItems();
    }

    public function AddressCount(): int
    {
        return (int) ($this->Member()?->AddressBook()->count() ?? 0);
    }

    /**
     * The items on the wishlist (silvershop-suite/wishlist), 0 without it.
     */
    public function WishlistCount(): int
    {
        $member = $this->Member();
        if (!$member || !$member->hasMethod('Wishlist')) {
            return 0;
        }
        $list = $member->Wishlist();

        return $list && $list->hasMethod('Items') ? (int) $list->Items()->count() : 0;
    }

    /**
     * The customer's active stock and price alerts (silvershop-suite/stock-alerts), 0 without it.
     */
    public function AlertCount(): int
    {
        if (!$this->page->hasMethod('MemberStockAlerts')) {
            return 0;
        }
        $alerts = $this->page->MemberStockAlerts();

        return is_object($alerts) && method_exists($alerts, 'count') ? (int) $alerts->count() : 0;
    }

    /**
     * The products on the customer's wishlist (silvershop-suite/wishlist), for the card grid.
     *
     * @return ArrayList<\SilverShop\Page\Product>
     */
    public function WishlistProducts(): ArrayList
    {
        $list = ArrayList::create();
        $member = $this->Member();
        $wishlist = $member && $member->hasMethod('Wishlist') ? $member->Wishlist() : null;
        if (!$wishlist || !$wishlist->hasMethod('Items')) {
            return $list;
        }
        foreach ($wishlist->Items() as $item) {
            $product = $item->hasMethod('Product') ? $item->Product() : null;
            if ($product instanceof \SilverShop\Page\Product && $product->exists() && $product->canView()) {
                $list->push($product);
            }
        }

        return $list;
    }

    /**
     * The newest placed order, for the card on the first page.
     */
    public function LatestOrder(): ?AccountOrderRow
    {
        $order = $this->page->allorders()
            ->filter('Status', (array) Order::config()->get('placed_status'))
            ->sort(['Placed' => 'DESC', 'ID' => 'DESC'])
            ->first();

        return $order instanceof Order ? AccountOrderRow::create($order, $this->page) : null;
    }

    /**
     * The first page of the order list shows the dashboard above it; later pages only the list.
     */
    public function IsFirstPage(): bool
    {
        return (int) $this->Pages()->CurrentPage() <= 1;
    }

    /**
     * The small line above the page's heading.
     */
    public function Eyebrow(): string
    {
        return match ($this->Section()) {
            'addresses' => _t('SilverShop\\Page\\AccountPage_AddressBook.Title', 'Default Addresses'),
            'profile' => _t('SilverShop\\Storefront.Account', 'Account'),
            'module' => (string) ($this->module['Eyebrow'] ?? ''),
            default => _t('SilverShop\\Storefront.Orders', 'Orders'),
        };
    }

    public function LogoutLink(): string
    {
        return (string) Security::logout_url();
    }

    /**
     * What was just done ("The address has been removed"), once: Text and Tone.
     */
    public function Message(): ?ArrayData
    {
        $this->message ??= AccountMessage::take() ?? false;

        return $this->message ?: null;
    }

    /**
     * The orders on this page of the list, newest first by the day they were ordered.
     *
     * @return ArrayList<AccountOrderRow>
     */
    public function Orders(): ArrayList
    {
        $rows = ArrayList::create();
        foreach ($this->Pages() as $order) {
            if ($order instanceof Order) {
                $rows->push(AccountOrderRow::create($order, $this->page));
            }
        }

        return $rows;
    }

    /**
     * The list of orders in pages, for the page links. Core decides which orders are the customer's.
     */
    public function Pages(): PaginatedList
    {
        if ($this->pages === null) {
            $orders = $this->page->allorders()
                ->filter('Status', (array) Order::config()->get('placed_status'))
                ->sort(['Placed' => 'DESC', 'ID' => 'DESC']);
            $this->pages = PaginatedList::create($orders, $this->page->getRequest())
                ->setPageLength(max(1, (int) AccountPart::config()->get('orders_per_page')));
        }

        return $this->pages;
    }

    public function HasOrders(): bool
    {
        return $this->Pages()->getTotalItems() > 0;
    }

    /**
     * Where to go when there are no orders yet: the shop's home page.
     */
    public function ShopLink(): string
    {
        return Controller::join_links(\SilverStripe\Control\Director::baseURL(), '/');
    }

    /**
     * The blocks of modules and the site in one place of the account (not of an order), see
     * {@see AccountPart::$blocks}.
     *
     * @return ArrayList<ArrayData>
     */
    public function Blocks(string $place): ArrayList
    {
        $member = Security::getCurrentUser();
        if (!$member instanceof Member) {
            return ArrayList::create();
        }
        $this->blocks ??= new Blocks(
            Blocks::sorted(AccountPart::config()->get('blocks')),
            $this->page,
            [$this->page, $member]
        );

        return $this->blocks->in($place);
    }

    /**
     * @return ArrayList<ArrayData>
     */
    public function Addresses(): ArrayList
    {
        $member = Security::getCurrentUser();

        return $member instanceof Member ? AccountAddresses::of($member, $this->page) : ArrayList::create();
    }

    /**
     * Everything the customer bought to download (silvershop-suite/downloads): Title, Link, and a Note when it can't be
     * downloaded any more.
     *
     * @return ArrayList<ArrayData>
     */
    public function Downloads(): ArrayList
    {
        $list = ArrayList::create();
        $member = Security::getCurrentUser();
        if (!$member instanceof Member || !$member->hasMethod('AvailableDownloads')) {
            return $list;
        }
        foreach ($member->AvailableDownloads() as $download) {
            $order = $download->grantingOrderFor($member);
            $note = match (true) {
                $download->hasExpiredFor($order) => _t('SilverShop\\Storefront.AccountDownloadExpired', 'expired'),
                $download->limitReachedFor($order, $member) => _t(
                    'SilverShop\\Storefront.AccountDownloadLimit',
                    'downloaded as often as allowed'
                ),
                default => '',
            };
            $list->push(ArrayData::create([
                'Title' => (string) $download->Title,
                'Link' => $note === '' ? (string) $download->DownloadLink() : '',
                'Note' => $note,
            ]));
        }

        return $list;
    }

    /**
     * Core's form for an address: a new one, or the one being changed (which then replaces it).
     */
    public function AddressForm(): Form
    {
        return $this->forms['address'] ??= $this->prepared($this->page->CreateAddressForm());
    }

    /**
     * The form opens by itself when there is no address yet, or when it was refused.
     */
    public function AddressFormIsOpen(): bool
    {
        $form = $this->AddressForm();

        return $this->editing !== null
            || !$this->Addresses()->exists()
            || ($form->getMessage() !== '' && $form->getMessageType() !== 'good')
            || FormErrors::refusedFields($form) !== [];
    }

    public function ProfileForm(): Form
    {
        return $this->forms['profile'] ??= $this->prepared($this->page->EditAccountForm());
    }

    public function PasswordForm(): Form
    {
        return $this->forms['password'] ??= $this->prepared($this->page->ChangePasswordForm());
    }

    public function AddressesLink(): string
    {
        return (string) $this->page->Link('addressbook');
    }

    /**
     * How to ask for a copy of the data, or to have the account removed: the shop's contact email. Empty without one.
     */
    public function PrivacyLine(): ?DBHTMLText
    {
        $email = AccountPart::config()->get('privacy_line') ? EmailShop::create(Order::create())->Email() : '';
        if ($email === '') {
            return null;
        }
        $text = _t(
            'SilverShop\\Storefront.AccountPrivacy',
            'Would you like a copy of your data, or your account removed? Email {email}.',
            ['email' => '{email}']
        );
        $link = sprintf(
            '<a class="silvershop-ui-link" href="mailto:%s">%s</a>',
            Convert::raw2att($email),
            Convert::raw2xml($email)
        );
        /** @var DBHTMLText $html */
        $html = DBField::create_field('HTMLFragment', str_replace('{email}', $link, Convert::raw2xml($text)));

        return $html;
    }

    /**
     * The items of the menu that this page has, in order.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function menuItems(AccountPageController $page): array
    {
        return array_filter(
            Blocks::sorted(AccountPart::config()->get('menu')),
            static function (array $item, string $name) use ($page): bool {
                $action = (string) ($item['action'] ?? $name);
                $when = (string) ($item['when'] ?? '');

                return ($action === 'index' || $page->hasAction($action))
                    && ($when === '' || Blocks::ask([$page], $when));
            },
            ARRAY_FILTER_USE_BOTH
        );
    }

    /**
     * @param array<string, mixed> $item
     */
    public static function itemTitle(string $name, array $item): string
    {
        $title = (string) ($item['title'] ?? '');
        $default = ucfirst(str_replace(['-', '_'], ' ', $name));
        if ($title === '') {
            return $default;
        }

        return html_entity_decode(
            str_contains($title, '.') && !str_contains($title, ' ') ? _t($title, $default) : $title
        );
    }

    private function action(): string
    {
        return (string) $this->page->getAction();
    }

    private function prepared(Form $form): Form
    {
        FormErrors::showAtFields($form);
        foreach (FormErrors::refusedFields($form) as $field) {
            $ids = array_filter(explode(' ', (string) $field->getAttribute('aria-describedby')));
            $error = $field->ID() . '_error';
            $isOurs = $field->getFieldHolderTemplate() === AccountFormExtension::FIELD_TEMPLATE;
            if ($isOurs && !in_array($error, $ids, true)) {
                $field->setAttribute('aria-describedby', implode(' ', [$error, ...$ids]));
            }
        }

        return $form->setTemplate('SilverShop/Storefront/Checkout/CheckoutForm');
    }
}
