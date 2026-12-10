<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email\Preview;

use SilverShop\Model\Order;
use SilverShop\Page\CheckoutPage;
use SilverShop\StorefrontComponents\Email\EmailImages;
use SilverShop\StorefrontComponents\Email\EmailPart;
use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Control\HTTP;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Middleware\HTTPCacheControlMiddleware;
use SilverStripe\Core\Config\Config;
use SilverStripe\i18n\i18n;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\Security\Permission;
use SilverStripe\Security\Security;
use SilverStripe\Versioned\Versioned;
use SilverStripe\View\Requirements;
use SilverStripe\View\SSViewer;

/**
 * The confirmation email in the browser, for developers: `dev/order-email`. Per case with made-up data, or for an
 * order of the shop, in light, dark and plain text. Also while the part is still off.
 *
 * It sends and writes nothing: no email, no record and no image size. It doesn't exist on a live site, and elsewhere
 * only an administrator can open it, because it shows the details of customers.
 */
class EmailPreviewController extends Controller
{
    private const PATH = 'dev/order-email';

    private const LANGUAGES = ['nl_NL', 'en_US', 'de_DE', 'fr_FR', 'it_IT', 'es_ES'];

    private const VIEWS = ['html' => 'Light', 'dark' => 'Dark', 'plain' => 'Plain text'];

    private static array $allowed_actions = [
        'index' => '->canInit',
        'show' => '->canInit',
    ];

    /**
     * Also asked by dev/ before it shows the link.
     */
    public function canInit(): bool
    {
        return !Director::isLive() && Permission::check('ADMIN');
    }

    protected function init(): void
    {
        parent::init();
        if (Director::isLive()) {
            $this->httpError(404);
        }
        HTTPCacheControlMiddleware::singleton()->disableCache(true);
        if (!$this->canInit()) {
            Security::permissionFailure($this);

            return;
        }
        // dev/ works with drafts, customers don't.
        Versioned::set_stage(Versioned::LIVE);
        Config::modify()->set(EmailImages::class, 'generate', false);
    }

    public function Link($action = null): string
    {
        return Controller::join_links(Director::baseURL(), self::PATH, (string) $action);
    }

    public function index(): DBHTMLText
    {
        $locale = $this->locale();

        return $this->renderWith('SilverShop/StorefrontComponents/Email/Preview/EmailPreview', [
            'IsEnabled' => EmailPart::isEnabled(),
            'Theme' => EmailPart::THEME,
            'Colour' => EmailPart::config()->get('colour'),
            'First' => $this->showLink(['case' => array_key_first(SampleOrder::CASES), 'locale' => $locale], 'html'),
            'Languages' => ArrayList::create(array_map(fn (string $language): ArrayData => ArrayData::create([
                'Title' => i18n::getData()->languageName(i18n::getData()->langFromLocale($language)),
                'Link' => Controller::join_links($this->Link(), '?locale=' . $language),
                'IsCurrent' => $language === $locale,
            ]), self::LANGUAGES)),
            'Cases' => $this->choices(array_map(
                static fn (string $case): array => ['case' => $case, 'locale' => $locale],
                array_combine(SampleOrder::CASES, array_keys(SampleOrder::CASES))
            )),
            'Orders' => $this->choices($this->latestOrders()),
        ]);
    }

    /**
     * The email itself: `?case=delivery&locale=nl_NL` or `?order=12`, and `view=html`, `dark` or `plain`.
     */
    public function show(HTTPRequest $request): HTTPResponse
    {
        $view = (string) $request->getVar('view');
        $id = (int) $request->getVar('order');
        $case = (string) $request->getVar('case');
        $order = $id ? Order::get()->exclude('Status', 'Cart')->byID($id) : null;
        if (!$order && !isset(SampleOrder::CASES[$case])) {
            return $this->httpError(404, 'There is no such case or order.');
        }

        $this->withPart(function () use ($order, $case, $view, &$body): void {
            $sample = $order ? null : SampleEmail::create(new SampleOrder($case, $this->locale()));
            $template = 'SilverShop/Model/Order_ConfirmationEmail' . ($view === 'plain' ? 'Plain' : '');
            /** @var DBHTMLText $result */
            $result = ArrayData::create([
                'Order' => $order ?? ArrayData::create(['SilverShopEmail' => $sample]),
                'PurchaseCompleteMessage' => CheckoutPage::get()->first()?->dbObject('PurchaseComplete'),
                'BaseURL' => Director::absoluteBaseURL(),
            ])->renderWith($template);
            // What Silverstripe does when it sends an email.
            $body = HTTP::absoluteURLs($view === 'plain' ? $result->Plain() : $result->RAW());
        });

        $type = $view === 'plain' ? 'text/plain' : 'text/html';

        return $this->getResponse()
            ->setBody($view === 'plain' ? $body : $this->scheme((string) $body, $view === 'dark'))
            ->addHeader('Content-Type', $type . '; charset=utf-8')
            ->addHeader('X-Robots-Tag', 'noindex');
    }

    /**
     * The language of the sample, when the link asks for one.
     */
    private function locale(): string
    {
        $locale = (string) $this->getRequest()->getVar('locale');

        return in_array($locale, self::LANGUAGES, true) ? $locale : i18n::get_locale();
    }

    /**
     * Light or dark whatever the computer is set to.
     */
    private function scheme(string $html, bool $isDark): string
    {
        return str_replace(
            ['(prefers-color-scheme: dark)', 'color-scheme: light dark;'],
            [$isDark ? 'all' : 'not all', 'color-scheme: ' . ($isDark ? 'dark' : 'light') . ';'],
            $html
        );
    }

    /**
     * With the part's templates, also when the site doesn't use them yet. Its own templates go first.
     */
    private function withPart(callable $render): void
    {
        $themes = SSViewer::get_themes();
        if (!EmailPart::isEnabled()) {
            $place = array_search(SSViewer::DEFAULT_THEME, $themes, true);
            $with = $themes;
            array_splice($with, $place === false ? count($with) : (int) $place, 0, [EmailPart::THEME]);
            SSViewer::set_themes($with);
        }
        Requirements::clear();
        try {
            $render();
        } finally {
            Requirements::restore();
            SSViewer::set_themes($themes);
        }
    }

    /**
     * The last orders of the shop.
     *
     * @return array<string, array<string, int>>
     */
    private function latestOrders(): array
    {
        $orders = [];
        $list = Order::get()->exclude('Status', 'Cart')->sort(['Placed' => 'DESC', 'ID' => 'DESC'])->limit(20);
        foreach ($list as $order) {
            $title = implode(', ', array_filter([
                (string) $order->Reference,
                $order->getName(),
                $order->getStatusI18N(),
                (string) $order->Locale,
            ]));
            $orders[$title] = ['order' => (int) $order->ID];
        }

        return $orders;
    }

    /**
     * @param array<string, array<string, int|string>> $choices title => what to show
     */
    private function choices(array $choices): ArrayList
    {
        $list = ArrayList::create();
        foreach ($choices as $title => $choice) {
            $views = ArrayList::create();
            foreach (self::VIEWS as $view => $label) {
                $views->push(ArrayData::create(['Title' => $label, 'Link' => $this->showLink($choice, $view)]));
            }
            $list->push(ArrayData::create(['Title' => (string) $title, 'Views' => $views]));
        }

        return $list;
    }

    /**
     * @param array<string, int|string> $choice
     */
    private function showLink(array $choice, string $view): string
    {
        return Controller::join_links($this->Link('show'), '?' . http_build_query($choice + ['view' => $view]));
    }
}
