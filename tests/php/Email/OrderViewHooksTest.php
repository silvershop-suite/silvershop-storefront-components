<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Email;

use SilverShop\Model\Order;
use SilverShop\StorefrontComponents\Confirmation\ConfirmationView;
use SilverShop\StorefrontComponents\Order\OrderRow;
use SilverShop\StorefrontComponents\Order\OrderView;
use SilverShop\StorefrontComponents\Tests\Email\Stub\OldRowsExtension;
use SilverShop\StorefrontComponents\Tests\Email\Stub\WarrantyExtension;
use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * One extension changes the thank-you page, the email and its plain text.
 */
class OrderViewHooksTest extends EmailTestCase
{
    protected function tearDown(): void
    {
        OrderView::remove_extension(WarrantyExtension::class);
        ConfirmationView::remove_extension(OldRowsExtension::class);
        OrderView::remove_extension(OldRowsExtension::class);
        parent::tearDown();
    }

    public function testAnExtensionOnTheSharedClassChangesBoth(): void
    {
        OrderView::add_extension(WarrantyExtension::class);
        $order = $this->order('Captured', self::PAID + ['Notes' => 'Ring twice']);
        $email = $this->send($order);

        $this->assertStringContainsString(
            "DETAILS\nBilling address:\nSame as the delivery address\n\n"
            . "Warranty:\nTwo years & a <day>\nFor the first owner\nWhat is covered: "
            . Director::absoluteBaseURL() . "/warranty?a=1&b=2\n\nDelivery address:\n",
            $email['PlainContent']
        );
        $words = $this->words($email['HtmlContent']);
        $this->assertStringContainsString(
            "Warranty\nTwo years & a <day>\nFor the first owner\nWhat is covered\nDelivery address\n",
            $words
        );
        $this->assertStringContainsString("Contact\nAda\nQuestions\n", $words);
        $this->assertStringContainsString("2\nRegister it for <free>.\n", $words);
        $this->assertStringContainsString("Quantity: 2, \$10.00 each\nMade in Mug\n", $words);
        $this->assertStringNotContainsString('Ring twice', $words . $email['PlainContent']);

        $rows = $this->pageRows($order);
        $this->assertSame(
            ['Billing address', 'Warranty', 'Delivery address', 'Payment', 'Contact'],
            array_keys($rows)
        );
        $this->assertSame(
            'Two years &amp; a &lt;day&gt;<br>For the first owner<br>'
            . '<a class="silvershop-ui-link" href="/warranty?a=1&amp;b=2">What is covered</a>',
            $rows['Warranty']
        );
    }

    public function testAnExtensionOfThePageStaysThere(): void
    {
        ConfirmationView::add_extension(OldRowsExtension::class);
        $order = $this->order();

        $rows = $this->pageRows($order);
        $this->assertSame(
            ['First', 'Delivery address', 'Payment', 'Contact', 'Billing address', 'Last'],
            array_keys($rows)
        );
        $this->assertSame('<em class="x">One</em> &amp; two<br>three', $rows['First']);
        $this->assertSame('a &lt; b', $rows['Last']);
        $this->assertSame('<strong>Ada</strong>', $rows['Contact']);
        $this->assertNeitherSays('One', $order);
    }

    public function testRowsWithHtmlBecomeTextInTheEmail(): void
    {
        OrderView::add_extension(OldRowsExtension::class);
        $order = $this->order();
        $email = $this->send($order);

        $this->assertStringNotContainsString('class="x"', $email['HtmlContent']);
        $this->assertStringContainsString(
            "Details\nFirst\nOne & two\nthree\nDelivery",
            $this->words($email['HtmlContent'])
        );
        $this->assertStringContainsString("Last:\na < b\n", $email['PlainContent']);
        $this->assertStringContainsString("Contact:\nAda\n", $email['PlainContent']);
    }

    public function testLinesAndValueAreTheSame(): void
    {
        $row = OrderRow::make('a', 'A', 10, ["one\ntwo", '<three>', ' ']);
        $this->assertSame('one<br>two<br>&lt;three&gt;', (string) $row->Value->getValue());
        $row->Value = 'four';
        $this->assertSame(['four'], $row->textLines());
        $row->Lines = ArrayList::create([ArrayData::create(['Text' => 'five'])]);
        $this->assertSame('five', (string) $row->Value->getValue());
        $this->assertFalse(OrderRow::make('b', 'B', 10, [''])->isFilled());
    }

    /**
     * @return array<string, string> label => what the page prints
     */
    private function pageRows(Order $order): array
    {
        $rows = [];
        foreach (ConfirmationView::create($order, ConfirmationView::SUCCESS, Controller::curr())->Rows() as $row) {
            $rows[(string) $row->Label] = $row->obj('Value')->forTemplate();
        }

        return $rows;
    }
}
