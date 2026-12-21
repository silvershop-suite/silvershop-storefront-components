<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\SignIn;

use SilverShop\StorefrontComponents\SignIn\SignInPart;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Model\ArrayData;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\Security\Member;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;
use SilverStripe\View\SSViewer;

/**
 * Silverstripe's own sign-in pages in the part's look: signing in, a forgotten password and a new one.
 */
class SignInPartTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $disable_themes = false;

    private const PAGE = 'silvershop-suite/storefront-components:/tests/php/Checkout/theme';

    private const LOGIN_FORMS = 'SilverStripe\LoginForms\EnablerExtension';

    private const PAGES = ['Security/login', 'Security/lostpassword', 'Security/lostpassword/passwordsent'];

    private string $password = '';

    protected function setUp(): void
    {
        parent::setUp();
        // With silverstripe/login-forms these pages have that module's look: silvershop-suite/auth turns it off.
        if (class_exists(self::LOGIN_FORMS)) {
            Security::remove_extension(self::LOGIN_FORMS);
        }
        $this->autoFollowRedirection = false;
        SecurityToken::disable();
        $this->logOut();
        SSViewer::set_themes(['$public', SignInPart::THEME, self::PAGE, '$default']);
        $this->password = 'Aa1-' . bin2hex(random_bytes(12));
        $member = Member::create(['FirstName' => 'Anna', 'Email' => 'anna@example.test']);
        $member->changePassword($this->password);
    }

    protected function tearDown(): void
    {
        SecurityToken::enable();
        parent::tearDown();
    }

    public function testNothingChangesWhileThePartIsOff(): void
    {
        // The module's templates are in $default: the sign-in pages must not be.
        SSViewer::set_themes(['$public', self::PAGE, '$default']);

        foreach (self::PAGES as $url) {
            $body = $this->body($url);
            $this->assertStringNotContainsString('silvershop-signin', $body, $url);
            $this->assertStringNotContainsString('parts/signin/client', $body, $url);
        }
    }

    public function testTheSettingForcesItOnOrOff(): void
    {
        $this->assertTrue(SignInPart::isEnabled());
        SignInPart::config()->set('enabled', false);
        $this->assertFalse(SignInPart::isEnabled());
        $this->assertStringNotContainsString('parts/signin/client', $this->body('Security/login'));

        SSViewer::set_themes(['$public', '$default']);
        SignInPart::config()->set('enabled', true);
        $this->assertTrue(SignInPart::isEnabled());
    }

    public function testSigningIn(): void
    {
        $body = $this->body('Security/login?BackURL=/somewhere');
        $this->assertStringContainsString('parts/signin/client/signin.css', $body);
        $this->assertStringContainsString('parts/signin/client/signin.js', $body);
        $this->assertStringContainsString('<h1 class="silvershop-signin__title">Welcome back</h1>', $body);
        $this->assertMatchesRegularExpression('#<input[^>]*type="email" name="Email"[^>]* required>#', $body);
        $this->assertMatchesRegularExpression('#<input[^>]*type="password" name="Password"[^>]* required>#', $body);
        $this->assertStringContainsString('name="Remember"', $body);
        $this->assertStringContainsString('name="AuthenticationMethod"', $body);
        $this->assertMatchesRegularExpression('#name="BackURL" value="/somewhere"#', $body);
        $this->assertMatchesRegularExpression('#href="[^"]*Security/lostpassword">Forgot password\?</a>#', $body);

        $response = $this->signIn($this->password);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('/somewhere', (string) $response->getHeader('Location'));
        $this->assertSame('anna@example.test', Security::getCurrentUser()?->Email);
    }

    public function testAFailedSignInIsSaidOnce(): void
    {
        $this->signIn('wrong');

        $body = $this->body('Security/login');
        $this->assertStringContainsString('silvershop-ui-message--bad', $body);
        $this->assertStringContainsString('role="alert" tabindex="-1" data-silvershop-signin-message', $body);
        $this->assertSame(1, substr_count($body, 'class="silvershop-signin-message__text"'));
        $this->assertStringContainsString('value="anna@example.test"', $body);

        $this->assertStringNotContainsString('silvershop-ui-message', $this->body('Security/login'), 'not again');
    }

    public function testAForgottenPassword(): void
    {
        $body = $this->body('Security/lostpassword');
        $this->assertStringContainsString('silvershop-signin--single', $body);
        $this->assertStringContainsString('parts/signin/client/signin.css', $body);
        $this->assertStringContainsString('name="Email"', $body);
        $this->assertStringNotContainsString('name="Password"', $body);
        $this->assertStringContainsString('Back to sign in', $body);

        $this->post('Security/lostpassword/lostPasswordForm', ['Email' => 'anna@example.test']);
        $this->assertEmailSent('anna@example.test');

        $sent = $this->body('Security/lostpassword/passwordsent');
        $this->assertStringContainsString('silvershop-signin-panel__text', $sent);
        $this->assertStringContainsString('Back to sign in', $sent);
        $this->assertStringNotContainsString('<form', $sent);
    }

    public function testANewPassword(): void
    {
        $this->logInAs(Member::get()->find('Email', 'anna@example.test'));

        $body = $this->body('Security/changepassword');
        $this->assertStringContainsString('silvershop-signin--single', $body);
        foreach (['_CurrentPassword', '_Password', '_ConfirmPassword'] as $name) {
            $this->assertStringContainsString('name="Password[' . $name . ']"', $body);
        }
        $this->assertStringNotContainsString('Back to sign in', $body, 'signed in already');
    }

    /**
     * A second step (silverstripe/mfa): a page of its own, without the text for signing in and "create an account".
     */
    public function testASecondStepHasThePageToItself(): void
    {
        $data = ['ClassName' => 'mfa', 'Form' => DBField::create_field('HTMLFragment', '<div class="mfa-app"></div>')];
        foreach (['SignInPageBody', 'SecurityPageBody'] as $template) {
            $html = (string) ArrayData::create($data)->renderWith('SilverShop/Storefront/SignIn/' . $template);
            $this->assertStringContainsString('silvershop-signin-panel--steps"><div class="mfa-app"></div></div>', $html);
            $this->assertSame(1, substr_count($html, 'silvershop-signin-panel '), $template);
        }
        $this->assertStringNotContainsString('silvershop-signin-panel--steps', $this->body('Security/login'));
    }

    public function testThePromisesAreASetting(): void
    {
        $body = $this->body('Security/login');
        $this->assertStringContainsString('Encrypted connection', $body);
        foreach (['30-day returns', 'never sell your data', 'Help when you need it'] as $promise) {
            $this->assertStringNotContainsString($promise, $body, 'only when the shop says so');
        }

        SignInPart::config()->set('promises', ['returns' => true]);
        $this->assertStringContainsString('30-day returns', $this->body('Security/login'));
        Config::modify()->set(SignInPart::class, 'promises', [
            'encrypted' => false, 'privacy' => false, 'returns' => false, 'help' => false,
        ]);
        $this->assertStringNotContainsString('silvershop-signin-promises', $this->body('Security/login'));
    }

    private function signIn(string $password): HTTPResponse
    {
        return $this->post('Security/login/default/LoginForm', [
            'AuthenticationMethod' => 'SilverStripe\Security\MemberAuthenticator\MemberAuthenticator',
            'Email' => 'anna@example.test',
            'Password' => $password,
            'BackURL' => '/somewhere',
            'action_doLogin' => 1,
        ]);
    }

    private function body(string $url): string
    {
        $response = $this->get($url);
        $this->assertSame(200, $response->getStatusCode(), $url);

        return (string) $response->getBody();
    }
}
