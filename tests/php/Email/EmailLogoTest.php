<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email;

use SilverShop\StorefrontComponents\Tests\Email\Stub\BrandStub;
use SilverStripe\Control\Director;
use SilverStripe\Core\Config\Config;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * The logo of a site without silvershop-suite/store-profile.
 */
class EmailLogoTest extends EmailTestCase
{
    protected static $required_extensions = [
        SiteConfig::class => [BrandStub::class],
    ];

    public function testTheLogoTheSiteGivesCoresEmails(): void
    {
        $config = SiteConfig::current_site_config();
        $config->LogoID = $this->image('header.png')->ID;
        $config->write();
        $order = $this->order();
        $this->assertStringNotContainsString('<img', $this->html($order), 'not the one of the header');

        Config::modify()->set(SiteConfig::class, 'stub_brand', '<img class="x" src="/assets/brand.png?a=1" alt="">');
        $this->assertStringNotContainsString('<img', $this->html($order), 'not an image address');

        Config::modify()->set(SiteConfig::class, 'stub_brand', '<a><img class="x" src="/assets/brand.png" alt=""></a>');
        $email = $this->send($order);
        $this->assertStringContainsString(
            '<img src="' . Director::absoluteBaseURL() . '/assets/brand.png" class="silvershop-logo" alt="The Example',
            $email['HtmlContent']
        );
        $this->assertSame([], $email['AttachedFiles'], 'not a file of this site');

        Config::modify()->set(SiteConfig::class, 'stub_brand', '<img src="/assets/brand.svg">');
        $this->assertStringNotContainsString('<img', $this->html($order), 'Gmail shows no svg');
    }
}
