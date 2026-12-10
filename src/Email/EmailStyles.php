<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email;

use SilverStripe\Core\Extensible;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\View\TemplateGlobalProvider;

/**
 * The look of the email. Mail programs drop stylesheets, so every element carries its own style. They are all here, by
 * name: `<td style="$SilverShopEmailStyle('text')">`. The classes next to them are for dark mode and small screens
 * only, see EmailStyle.ss.
 *
 * Extension: `updateStyles(array &$styles)`, name => CSS. Leave out quotes: the CSS is in an attribute.
 */
class EmailStyles implements TemplateGlobalProvider
{
    use Extensible;
    use Injectable;

    private const INK = '#1c1c1c';

    private const MUTED = '#595959';

    private const LINE = '#d9d9d9';

    private const CARD = '#ffffff';

    /** Behind the order box: a link has to be readable there too. */
    private const TINT = '#f4f4f4';

    private const DARK_CARD = '#1c1c1e';

    /** No quotes, so also none in the attributes. */
    private const FONT = 'font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;';

    /** @var array<string, array<string, string>> by colour */
    private array $styles = [];

    public static function get_template_global_variables(): array
    {
        return [
            'SilverShopEmailStyle' => 'style',
            'SilverShopEmailColour' => 'colour',
        ];
    }

    public static function style(string $name): string
    {
        return self::singleton()->styles()[$name] ?? '';
    }

    /**
     * The shop's colour for a purpose: `button`, `button-ink`, `link`, and these with `dark-` for dark mode.
     */
    public static function colour(string $name): string
    {
        $colour = EmailColour::of((string) EmailPart::config()->get('colour'));
        $dark = $colour->on(self::DARK_CARD, 9);

        return match ($name) {
            // A few colours, like bright pink, go a little darker under white text.
            'button' => $colour->on($colour->ink(), 4.5)->hex,
            'button-ink' => $colour->ink(),
            'link' => $colour->on(self::TINT, 4.5)->hex,
            'dark-button', 'dark-link' => $dark->hex,
            'dark-button-ink' => $dark->ink(),
            default => '',
        };
    }

    /**
     * @return array<string, string>
     */
    public function styles(): array
    {
        $colour = (string) EmailPart::config()->get('colour');
        if (!isset($this->styles[$colour])) {
            $styles = $this->defaults();
            $this->extend('updateStyles', $styles);
            $this->styles[$colour] = $styles;
        }

        return $this->styles[$colour];
    }

    /**
     * @return array<string, string>
     */
    private function defaults(): array
    {
        // In a table inside a section; the font comes from the section. Short, because every product repeats it and
        // Gmail cuts off an email of more than 102 KB.
        $inner = 'font-size:16px;line-height:1.5;color:' . self::INK . ';';
        $text = self::FONT . $inner;
        $rule = 'border-top:1px solid ' . self::LINE . ';';
        $wrap = 'word-wrap:break-word;word-break:break-word;';
        $frame = 'width:100%;border:1px solid ' . self::LINE . ';border-radius:6px;border-collapse:separate;';
        $title = self::FONT . 'line-height:1.3;font-weight:700;color:' . self::INK . ';';
        $button = 'border-radius:6px;background-color:' . self::colour('button') . ';';

        // The space at the sides shrinks with the screen, also without a media query: 32 and 24 px in an email of 600
        // px. Outlook on Windows doesn't know percentages.
        $pad = static fn (int $top, int $bottom): string => "padding:{$top}px 5.35% {$bottom}px;"
            . "mso-padding-alt:{$top}px 32px {$bottom}px 32px;";
        $boxPad = static fn (int $bottom): string => "padding:18px 4.5% {$bottom}px;"
            . "mso-padding-alt:18px 24px {$bottom}px 24px;border:0;";

        return [
            'body' => 'margin:0;padding:0;width:100%;background-color:#f2f2f2;',
            // Only for the list of messages.
            'preview' => 'display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;'
                . 'color:#f2f2f2;',
            'canvas' => 'width:100%;background-color:#f2f2f2;',
            'outer' => 'padding:24px 12px;',
            'card' => 'width:100%;max-width:600px;background-color:' . self::CARD . ';border:1px solid ' . self::LINE
                . ';border-radius:6px;border-collapse:separate;',
            'full' => 'width:100%;',
            // The sections of the card.
            'header' => $pad(20, 20) . 'border-bottom:1px solid ' . self::LINE . ';',
            'first' => $pad(32, 0),
            'section' => $pad(28, 0) . $text . $wrap,
            'action' => $pad(20, 0),
            'end' => 'padding:0 0 32px;font-size:0;line-height:0;',
            'footer' => $pad(20, 24) . $rule . $text . 'font-size:14px;color:' . self::MUTED . ';' . $wrap,
            // Text.
            'title' => 'margin:0 0 8px;' . $title . 'font-size:28px;line-height:1.2;',
            'heading' => 'margin:0;' . $title . 'font-size:20px;',
            'brand' => $title . 'font-size:18px;text-decoration:none;',
            'logo' => 'display:block;border:0;max-width:100%;height:auto;' . $title . 'font-size:18px;',
            'text' => $text . $wrap,
            'paragraph' => 'margin:8px 0 0;',
            'flat' => 'margin:0;',
            'note' => 'font-size:14px;font-weight:400;color:' . self::MUTED . ';',
            'count' => 'font-size:15px;font-weight:400;color:' . self::MUTED . ';white-space:nowrap;',
            'nowrap' => 'white-space:nowrap;',
            'link' => 'color:' . self::colour('link') . ';text-decoration:underline;',
            // What happened.
            'mark' => 'width:80px;padding:0;',
            'good' => 'width:56px;height:56px;border:2px solid #1d7a46;border-radius:50%;background-color:#ecf5f0;'
                . self::FONT . 'font-size:26px;line-height:1;color:#1d7a46;',
            'facts' => 'margin:4px 0 0;font-size:0;',
            'fact' => 'display:inline-block;vertical-align:top;padding:12px 28px 0 0;',
            'fact-label' => 'margin:0;' . self::FONT . 'font-size:14px;line-height:1.5;color:' . self::MUTED . ';',
            'fact-value' => 'margin:0;' . $text . 'white-space:nowrap;',
            'separate' => 'border-collapse:separate;',
            // Boxes.
            'frame' => $frame,
            'tint' => $frame . 'background-color:' . self::TINT . ';',
            'box' => $boxPad(20),
            'box-rows' => $boxPad(8),
            'steps' => 'width:100%;margin:4px 0 0;',
            'step-mark' => 'width:40px;padding:10px 0 0;',
            'number' => 'width:26px;height:26px;border:1px solid #767676;border-radius:50%;' . self::FONT
                . 'font-size:14px;line-height:1;font-weight:700;color:' . self::INK . ';',
            'step' => 'padding:10px 0 0;' . $inner . $wrap,
            'button-frame' => $button . 'border-collapse:separate;',
            // Outlook on Windows takes the space from the cell, others from the link.
            'button' => $button . 'mso-padding-alt:13px 24px;',
            'button-link' => 'display:inline-block;padding:13px 24px;mso-padding-alt:0;' . self::FONT
                . 'font-size:16px;line-height:1.25;font-weight:700;color:' . self::colour('button-ink')
                . ';text-decoration:none;',
            // The order.
            'lines' => 'width:100%;margin:14px 0 0;',
            'photo' => 'width:80px;padding:14px 0;' . $rule,
            'image' => 'display:block;width:64px;height:64px;border:0;border-radius:6px;background-color:#ffffff;',
            'line' => 'padding:14px 12px 14px 0;' . $rule . $inner . $wrap,
            'line-detail' => 'margin:2px 0 0;font-size:14px;color:' . self::MUTED . ';',
            'line-total' => 'padding:14px 0;' . $rule . $inner . 'white-space:nowrap;',
            'totals' => 'width:100%;padding:8px 0 0;' . $rule . 'border-collapse:separate;',
            'sum' => 'width:100%;margin:14px 0 0;padding:8px 0 0;' . $rule . 'border-collapse:separate;',
            'amount-label' => 'padding:6px 12px 0 0;' . $inner . $wrap,
            'amount' => 'padding:6px 0 0;' . $inner . 'white-space:nowrap;',
            'total-label' => 'padding:6px 12px 0 0;' . $inner . 'font-size:20px;',
            'total' => 'padding:6px 0 0;' . $inner . 'font-size:20px;white-space:nowrap;',
            // The details: the label is above its value when there is no room beside it.
            'rows' => 'width:100%;margin:6px 0 0;',
            'row-first' => 'padding:12px 0;font-size:0;',
            'row' => 'padding:12px 0;' . $rule . 'font-size:0;',
            'row-label' => 'display:inline-block;width:150px;vertical-align:top;' . $inner . $wrap,
            'row-value' => 'display:inline-block;width:100%;max-width:330px;vertical-align:top;' . $inner . $wrap,
        ];
    }
}
