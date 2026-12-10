<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email;

use DOMElement;
use SilverStripe\Control\Director;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\View\Parsers\HTMLValue;

/**
 * Text ready for an email: plain lines made safe, and what the shop wrote in the CMS with the styles on the elements
 * themselves and full addresses in the links.
 */
class EmailText
{
    use Injectable;

    private const STYLES = [
        'p' => 'paragraph',
        'h1' => 'heading',
        'h2' => 'heading',
        'h3' => 'heading',
        'h4' => 'heading',
        'a' => 'link',
        'img' => 'logo',
    ];

    private const CLASSES = ['a' => 'silvershop-link', 'h1' => 'silvershop-ink', 'h2' => 'silvershop-ink'];

    /**
     * Plain text, safe to show. A time stays on one line ("13:00–17:00").
     */
    public function line(string $text): DBHTMLText
    {
        $text = $this->clean(str_replace(["\r\n", "\r"], "\n", $text));
        $html = str_replace("\n", '<br>', Convert::raw2xml($text));

        return $this->field((string) preg_replace(
            '/\d{1,2}:\d{2}–\d{1,2}:\d{2}/u',
            '<span style="' . EmailStyles::style('nowrap') . '">$0</span>',
            $html
        ));
    }

    /**
     * On the page special characters keep a time on one line, but not every mail program knows those.
     */
    public function clean(string $text): string
    {
        return str_replace("\u{2060}", '', $text);
    }

    /**
     * What the shop wrote, as HTML.
     */
    public function html(string $html): ?DBHTMLText
    {
        $value = $this->parse($html);
        if (!$value) {
            return null;
        }
        foreach (self::STYLES as $tag => $style) {
            foreach ($value->query('//' . $tag) as $element) {
                if ($element instanceof DOMElement) {
                    $element->setAttribute('style', EmailStyles::style($style));
                    $element->setAttribute('class', self::CLASSES[$tag] ?? 'silvershop-text');
                }
            }
        }

        return $this->field($value->getContent());
    }

    /**
     * "our page (https://example.com/page)": without markup a link is only its text.
     */
    public function plain(string $html): ?DBHTMLText
    {
        $value = $this->parse($html);
        if (!$value) {
            return null;
        }
        foreach ($value->query('//a[@href]') as $link) {
            $address = $link instanceof DOMElement ? $link->getAttribute('href') : '';
            $address = (string) preg_replace('/^(mailto|tel):/', '', $address);
            if ($address !== '' && trim($link->textContent) !== $address) {
                $link->appendChild($link->ownerDocument->createTextNode(' (' . $address . ')'));
            }
        }
        $text = (string) preg_replace('#</(h\d|li|div|tr)>#i', '<br>', $value->getContent());

        return $this->field($text);
    }

    private function parse(string $html): ?HTMLValue
    {
        if (trim(strip_tags($html, ['img'])) === '') {
            return null;
        }
        $value = HTMLValue::create($html);
        foreach (['a' => 'href', 'img' => 'src'] as $tag => $attribute) {
            foreach ($value->query('//' . $tag . '[@' . $attribute . ']') as $element) {
                if ($element instanceof DOMElement) {
                    $address = $element->getAttribute($attribute);
                    // Not for mailto: and the like.
                    if (!preg_match('/^(\w+:|#)/', $address)) {
                        $element->setAttribute($attribute, (string) Director::absoluteURL($address));
                    }
                }
            }
        }

        return $value;
    }

    private function field(string $html): DBHTMLText
    {
        /** @var DBHTMLText $field */
        $field = DBField::create_field('HTMLFragment', $html);

        return $field;
    }
}
