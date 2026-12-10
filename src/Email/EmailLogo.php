<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email;

use SilverStripe\Assets\File;
use SilverStripe\Assets\Storage\DBFile;
use SilverStripe\Control\Director;
use SilverStripe\Model\ModelData;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * The shop's logo: that of silvershop-suite/store-profile, or the image that a site gives core's own emails with
 * `SiteConfig::ShopEmailBrand()`.
 */
class EmailLogo extends ModelData
{
    /** On the screen. */
    private const WIDTH = 220;

    private const HEIGHT = 64;

    private SiteConfig $config;

    private DBFile|File|null $file;

    public function __construct()
    {
        parent::__construct();
        $this->config = SiteConfig::current_site_config();
        // Not just any Logo of the site: that can be one for a dark header.
        $logo = $this->hasProfile() && $this->config->hasMethod('Logo') ? $this->config->Logo() : null;
        $this->file = EmailImages::singleton()->within($logo, self::WIDTH, self::HEIGHT);
    }

    /**
     * Its address on the site, or empty: then the email shows the shop's name.
     */
    public function URL(): string
    {
        if ($this->file) {
            return (string) Director::absoluteURL((string) $this->file->getURL(false));
        }
        $brand = !$this->hasProfile() && $this->config->hasMethod('ShopEmailBrand')
            ? (string) $this->config->ShopEmailBrand()
            : '';

        return preg_match('/<img[^>]+src="([^"]+\.(?:png|jpe?g|gif))"/i', $brand, $match)
            ? (string) Director::absoluteURL(html_entity_decode($match[1]))
            : '';
    }

    /**
     * Outlook on Windows needs the size; 0 when it isn't known.
     */
    public function Width(): int
    {
        $width = (int) $this->file?->getWidth();
        $height = (int) $this->file?->getHeight();

        return $width && $height
            ? (int) round(min($width / 2, self::WIDTH, self::HEIGHT * $width / $height))
            : 0;
    }

    /**
     * To send it along; null when it isn't a file of this site.
     */
    public function file(): DBFile|File|null
    {
        return $this->file;
    }

    private function hasProfile(): bool
    {
        return $this->config->hasMethod('StoreProfileName');
    }
}
