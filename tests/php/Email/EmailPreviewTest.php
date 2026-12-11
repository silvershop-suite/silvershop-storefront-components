<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email;

use PHPUnit\Framework\Attributes\DataProvider;
use SilverShop\Model\Order;
use SilverShop\StorefrontComponents\Email\EmailPart;
use SilverShop\StorefrontComponents\Email\Preview\EmailPreviewController;
use SilverShop\StorefrontComponents\Email\Preview\SampleOrder;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse_Exception;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Core\Kernel;
use SilverStripe\ORM\DB;
use SilverStripe\View\SSViewer;

/**
 * dev/order-email: only for administrators, not on a live site, and without sending or writing anything.
 */
class EmailPreviewTest extends EmailTestCase
{
    private const LINK = 'dev/order-email';

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        $this->logOut();
    }

    protected function tearDown(): void
    {
        $this->environment(Kernel::DEV);
        parent::tearDown();
    }

    #[DataProvider('provideLinks')]
    public function testVisitorsAndCustomersSeeNothing(string $link): void
    {
        $order = $this->order();
        $link = str_replace('ID', (string) $order->ID, $link);
        foreach ([Kernel::DEV, Kernel::TEST] as $environment) {
            $this->environment($environment);
            $this->logOut();
            $this->assertNoEmail($link);
            $this->logInWithPermission('CMS_ACCESS_CMSMain');
            $this->assertNoEmail($link);
        }
    }

    #[DataProvider('provideLinks')]
    public function testNobodySeesItOnALiveSite(string $link): void
    {
        $link = str_replace('ID', (string) $this->order()->ID, $link);
        $this->logInWithPermission('ADMIN');
        $this->environment(Kernel::LIVE);
        $this->assertNoEmail($link);

        // Silverstripe itself asks for a confirmation first. Behind that there is nothing either.
        [$path, $query] = explode('?', $link . '?');
        parse_str($query, $parameters);
        $request = new HTTPRequest('GET', (string) substr($path, strlen(self::LINK) + 1), $parameters);
        $request->setSession($this->session());
        $this->expectException(HTTPResponse_Exception::class);
        $this->expectExceptionCode(404);
        EmailPreviewController::create()->handleRequest($request);
    }

    public function testItIsNotEvenRegisteredOnALiveSite(): void
    {
        $config = (string) file_get_contents(dirname(__DIR__, 3) . '/_config/email.yml');

        $this->assertMatchesRegularExpression(
            "/Except:\n  environment: 'live'\n---\n#[^\n]+\n"
            . "SilverStripe.Dev.DevelopmentAdmin:\n  controllers:\n    order-email:/",
            $config
        );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function provideLinks(): array
    {
        return [
            'overview' => [self::LINK],
            'order' => [self::LINK . '/show?order=ID'],
            'plain text' => [self::LINK . '/show?order=ID&view=plain'],
            'case' => [self::LINK . '/show?case=delivery'],
        ];
    }

    public function testTheOverview(): void
    {
        $order = $this->order();
        $this->logInWithPermission('ADMIN');
        $response = $this->get(self::LINK);
        $body = (string) $response->getBody();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('no-store', (string) $response->getHeader('Cache-Control'));
        $this->assertStringContainsString('The part is on', $body);
        $this->assertSame(3 * count(SampleOrder::CASES) + 1, substr_count($body, 'show?case='));
        $this->assertSame(3, substr_count($body, 'show?order=' . $order->ID . '&amp;view='));
    }

    public function testEveryCaseInEveryLanguageInLightDarkAndPlainText(): void
    {
        $this->logInWithPermission('ADMIN');
        $before = $this->everything();
        $titles = ['nl_NL' => 'Bedankt voor de bestelling', 'de_DE' => 'Vielen Dank für deine Bestellung'];
        $short = ['nl_NL' => 'De betaling is ontvangen', 'de_DE' => 'Die Zahlung ist eingegangen'];
        foreach (array_keys(SampleOrder::CASES) as $case) {
            foreach ($case === 'payment' ? $short : $titles as $locale => $title) {
                $link = self::LINK . '/show?case=' . $case . '&locale=' . $locale . '&view=';
                foreach (['html' => 'not all', 'dark' => 'all'] as $view => $media) {
                    $response = $this->get($link . $view);
                    $this->assertSame(200, $response->getStatusCode(), $case);
                    $this->assertStringContainsString($title, $this->words((string) $response->getBody()));
                    $this->assertStringContainsString('@media ' . $media . ' {', (string) $response->getBody());
                }
                $response = $this->get($link . 'plain');
                $this->assertSame('text/plain; charset=utf-8', $response->getHeader('Content-Type'));
                $this->assertStringStartsWith($title, (string) $response->getBody());
            }
        }
        $this->assertSame($before, $this->everything(), 'nothing is written');
        $this->assertNull($this->findEmail('/.+/'));
    }

    public function testAnOrderOfTheShopIsWhatCoreWouldSend(): void
    {
        $order = $this->order('Captured', self::PAID + ['Locale' => 'nl_NL']);
        $email = $this->send($order);
        $this->clearEmails();
        $this->logInWithPermission('ADMIN');
        $before = $this->everything();

        $this->assertSame(
            $this->words($email['HtmlContent']),
            $this->words((string) $this->get(self::LINK . '/show?order=' . $order->ID)->getBody())
        );
        $this->assertSame(
            $email['PlainContent'],
            (string) $this->get(self::LINK . '/show?order=' . $order->ID . '&view=plain')->getBody()
        );
        $this->assertSame($before, $this->everything(), 'nothing is written');
        $this->assertNull($this->findEmail('/.+/'));
    }

    public function testPhotosAreShownWithoutMakingNewSizes(): void
    {
        $order = $this->order('Captured', self::PAID, [['Title' => 'Mug', 'ImageID' => $this->image()->ID]]);
        $this->logInWithPermission('ADMIN');
        $before = $this->everything();
        $body = (string) $this->get(self::LINK . '/show?order=' . $order->ID)->getBody();

        $this->assertMatchesRegularExpression('#<img src="http[^"]+/photo\.png" width="64" height="64"#', $body);
        $this->assertSame($before, $this->everything());
    }

    public function testItAlsoWorksBeforeThePartIsOn(): void
    {
        SSViewer::set_themes(['$public', '$default']);
        $this->logInWithPermission('ADMIN');

        $this->assertStringContainsString(EmailPart::THEME, (string) $this->get(self::LINK)->getBody());
        $body = (string) $this->get(self::LINK . '/show?case=pickup&locale=en_US')->getBody();
        $this->assertStringContainsString('Thank you for your order', $this->words($body));
        $this->assertSame(['$public', '$default'], SSViewer::get_themes());
    }

    public function testACartOrAnUnknownCaseIsNotFound(): void
    {
        $cart = Order::create(['Status' => 'Cart']);
        $cart->write();
        $this->logInWithPermission('ADMIN');

        foreach (['', '?order=' . $cart->ID, '?order=999', '?case=nothing'] as $query) {
            $this->assertSame(404, $this->get(self::LINK . '/show' . $query)->getStatusCode(), $query);
        }
    }

    private function assertNoEmail(string $link): void
    {
        $response = $this->get($link);
        $this->assertNotSame(200, $response->getStatusCode(), $link);
        $this->assertStringNotContainsString('Ada', (string) $response->getBody());
        $this->assertStringNotContainsString('silvershop-canvas', (string) $response->getBody());
    }

    private function environment(string $type): void
    {
        Injector::inst()->get(Kernel::class)->setEnvironment($type);
    }

    /**
     * Every record and file.
     *
     * @return array<string, mixed>
     */
    private function everything(): array
    {
        $all = [];
        foreach (DB::table_list() as $table) {
            // Signing in is remembered, that isn't the preview.
            if (!preg_match('/^(Member|LoginAttempt|RememberLoginHash|LoginSession)/i', $table)) {
                $all[$table] = md5(serialize(iterator_to_array(DB::query('SELECT * FROM "' . $table . '"'))));
            }
        }
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
            TestAssetStore::base_path(),
            \FilesystemIterator::SKIP_DOTS
        ));
        foreach ($files as $file) {
            $all['files'][] = $file->getPathname();
        }

        return $all;
    }
}
