<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\SignIn;

use SilverShop\StorefrontComponents\SignIn\SignInPart;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Security\Member;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * Creating an account with silvershop-suite/auth: its own page, and beside signing in.
 */
class RegisterTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    private const PAGE = 'silvershop-suite/storefront-components:/tests/php/Checkout/theme';

    private const CONTROLLER = 'SilverShop\Auth\Control\RegisterController';

    protected function setUp(): void
    {
        parent::setUp();
        if (!class_exists(self::CONTROLLER)) {
            $this->markTestSkipped('Needs silvershop-suite/auth.');
        }
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        $this->logOut();
        SSViewer::set_themes(['$public', SignInPart::THEME, self::PAGE, '$default']);
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        parent::tearDown();
    }

    public function testNothingChangesWhileThePartIsOff(): void
    {
        SSViewer::set_themes(['$public', self::PAGE, '$default']);

        $body = $this->body('register');
        $this->assertStringContainsString('silvershop-auth--register', $body, "the module's own page");
        $this->assertStringNotContainsString('silvershop-signin', $body);
        $this->assertStringNotContainsString('parts/signin/client', $body);
    }

    public function testThePageAndThePanelBesideSigningIn(): void
    {
        $page = $this->body('register');
        $this->assertStringContainsString('parts/signin/client/signin.css', $page);
        $this->assertStringContainsString('<h1 class="silvershop-signin__title">Create account</h1>', $page);
        $signIn = $this->body('Security/login');
        $this->assertStringContainsString('data-silvershop-signin-tabs hidden>', $signIn);
        $this->assertStringContainsString('id="register"', $signIn);

        foreach ([$page, $signIn] as $body) {
            $names = ['FirstName', 'Surname', 'Password[_Password]', 'Password[_ConfirmPassword]', 'AgreeTerms'];
            foreach ($names as $name) {
                $this->assertSame(1, substr_count($body, 'name="' . $name . '"'), $name);
            }
            $this->assertStringContainsString('At least 8 characters', $body);
            $this->assertStringContainsString('name="action_doRegister"', $body);
        }
    }

    public function testWhatIsWrongStandsAtItsField(): void
    {
        $this->register(['Surname' => '', 'Password' => ['_Password' => 'abc', '_ConfirmPassword' => 'abd']]);

        $body = $this->body('register');
        $this->assertStringContainsString('value="Anna"', $body);
        preg_match_all('#<p class="[^"]*silvershop-signin-field__error" id="([^"]+)">#', $body, $errors);
        $this->assertSame(
            ['RegisterForm_RegisterForm_Surname_error', 'RegisterForm_RegisterForm_Password_Password_error'],
            $errors[1],
            'the error of the passwords once, under the first'
        );
        foreach ($errors[1] as $id) {
            $this->assertMatchesRegularExpression('#aria-invalid="true" aria-describedby="[^"]*' . $id . '#', $body);
        }
        $this->assertSame(
            3,
            substr_count($body, 'RegisterForm_RegisterForm_Password_Password_error'),
            'both fields refer to it'
        );
        $this->assertNull(Member::get()->find('Email', 'anna@example.test'));
    }

    public function testCreatingAnAccount(): void
    {
        $response = $this->register();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('Anna', Member::get()->find('Email', 'anna@example.test')?->FirstName);
    }

    public function testAnAddressThatHasAnAccountGetsAFriendlyAnswer(): void
    {
        Member::create(['FirstName' => 'Anna', 'Email' => 'anna@example.test'])->write();
        $this->register();

        $body = $this->body('register');
        $this->assertStringContainsString('silvershop-ui-message--good', $body);
        $this->assertStringNotContainsString('silvershop-ui-message--bad', $body);
        $this->assertEmailSent('anna@example.test');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function register(array $data = []): HTTPResponse
    {
        $password = 'Aa1-' . bin2hex(random_bytes(12));
        $this->get('register');

        return $this->post('register/RegisterForm', $data + [
            'FirstName' => 'Anna',
            'Surname' => 'Jansen',
            'Email' => 'anna@example.test',
            'Password' => ['_Password' => $password, '_ConfirmPassword' => $password],
            'AgreeTerms' => 1,
            'action_doRegister' => 1,
        ]);
    }

    private function body(string $url): string
    {
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), $url);

        return (string) $response->getBody();
    }
}
