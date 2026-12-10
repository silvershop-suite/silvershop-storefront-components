<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email;

use SilverStripe\Control\Email\Email;
use SilverStripe\Control\Email\MailerSubscriber;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Extension;
use Symfony\Component\Mailer\Event\MessageEvent;

/**
 * Puts the logo in the email itself just before it is sent. Only in the emails of this part; without this step the
 * logo is loaded from the site.
 *
 * @extends Extension<MailerSubscriber>
 */
class EmailLogoExtension extends Extension
{
    /** EmailHeader.ss */
    private const MARK = 'class="silvershop-logo"';

    protected function updateOnMessage(Email $email, MessageEvent $event): void
    {
        $html = $email->getHtmlBody();
        if (!is_string($html) || !str_contains($html, self::MARK) || !EmailPart::config()->get('embed_logo')) {
            return;
        }
        $logo = EmailLogo::create();
        $file = $logo->file();
        $source = 'src="' . Convert::raw2att($logo->URL()) . '"';
        $content = $file && str_contains($html, $source) ? (string) $file->getString() : '';
        if ($content === '') {
            return;
        }
        $name = 'silvershop-logo.' . pathinfo((string) $file->getURL(false), PATHINFO_EXTENSION);
        $email->embed($content, $name, (string) $file->getMimeType());
        $email->html(str_replace($source, 'src="cid:' . $name . '"', $html));
    }
}
