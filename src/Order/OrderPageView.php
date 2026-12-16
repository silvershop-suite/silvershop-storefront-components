<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Order;

use SilverShop\Forms\OrderActionsForm;
use SilverShop\Model\Order;
use SilverShop\Page\AccountPage;
use SilverShop\Page\AccountPageController;
use SilverShop\StorefrontComponents\Account\AccountMessage;
use SilverShop\StorefrontComponents\Account\AccountPart;
use SilverShop\StorefrontComponents\Email\EmailShop;
use SilverShop\StorefrontComponents\View\Blocks;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Convert;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\Security\Security;

/**
 * One placed order on its own page, for the customer in the account and for a guest on core's `checkout/order` page:
 * where it stands, what the customer can do now (pay, cancel, withdraw, follow the parcel), the lines and the details.
 * The page's controller (with core's OrderManipulationExtension) has already checked that the visitor may see it, and
 * core's form to pay or cancel checks that again.
 */
class OrderPageView extends OrderView
{
    private Form|false|null $payForm = null;

    private Form|false|null $cancelForm = null;

    private ?Blocks $blocks = null;

    private ArrayData|false|null $message = null;

    public function __construct(Order $order, private readonly Controller $controller)
    {
        parent::__construct($order);
    }

    /**
     * The order as a row of the account's list, for its progress line (AccountTimeline).
     */
    public function Progress(): \SilverShop\StorefrontComponents\Account\AccountOrderRow
    {
        return \SilverShop\StorefrontComponents\Account\AccountOrderRow::create($this->order, $this->controller);
    }

    public function IsPending(): bool
    {
        return OrderStatus::singleton()->isPending($this->order);
    }

    /**
     * "Order 1042".
     */
    public function Title(): string
    {
        return _t('SilverShop\\Storefront.OrderTitle', 'Order {number}', [
            'number' => (string) $this->order->Reference,
        ]);
    }

    /**
     * One of the states of {@see OrderStatus}.
     */
    public function State(): string
    {
        return OrderStatus::singleton()->state($this->order);
    }

    public function StateText(): string
    {
        return OrderStatus::singleton()->text($this->order);
    }

    public function Tone(): string
    {
        return OrderStatus::singleton()->tone($this->State());
    }

    public function IsCancelled(): bool
    {
        return $this->State() === OrderStatus::CANCELLED;
    }

    /**
     * Core's form to pay what is still open, with the payment methods as the checkout shows them. Null when nothing is
     * to pay online (core leaves out the methods that are settled later, like an invoice), while a payment is being
     * confirmed (so nobody pays twice), and for an order that was withdrawn from.
     */
    public function PayForm(): ?Form
    {
        if ($this->payForm === null) {
            $isClosed = in_array(
                $this->State(),
                [OrderStatus::CANCELLED, OrderStatus::WITHDRAWN, OrderStatus::REFUNDED],
                true
            );
            $form = $this->IsPending() || $isClosed ? null : $this->actionsForm();
            $form?->Actions()->removeByName('action_docancel');
            $this->payForm = $form && $form->Actions()->fieldByName('action_dopayment')
                ? $this->preparePayment($form)
                : false;
        }

        return $this->payForm ?: null;
    }

    /**
     * Unpaid, but there is no way to pay online: the customer contacts the shop.
     */
    public function NeedsContactToPay(): bool
    {
        return $this->State() === OrderStatus::UNPAID && !$this->PayForm();
    }

    /**
     * Core's form to cancel the order, when the shop allows that for this order now. The customer confirms first.
     */
    public function CancelForm(): ?Form
    {
        if ($this->cancelForm === null) {
            $form = $this->actionsForm();
            $action = $form?->Actions()->fieldByName('action_docancel');
            if ($form && $action) {
                $order = $form->Fields()->dataFieldByName('OrderID');
                // Only what cancelling needs: the payment methods belong to the other form.
                $form->setFields(FieldList::create(array_filter([$order])));
                $form->setActions(FieldList::create($action->setTitle(_t(
                    'SilverShop\\Storefront.OrderCancelConfirm',
                    'Yes, cancel the order'
                ))));
                $form->setHTMLID('silvershop-order-cancel-form');
                $this->cancelForm = $form->setTemplate('SilverShop/Storefront/Order/OrderCancelForm');
            } else {
                $this->cancelForm = false;
            }
        }

        return $this->cancelForm ?: null;
    }

    /**
     * The blocks of modules and the site in one place of the order's page, see {@see AccountPart::$blocks}.
     *
     * @return ArrayList<\SilverStripe\Model\ArrayData>
     */
    public function Blocks(string $place): ArrayList
    {
        $this->blocks ??= new Blocks(
            Blocks::sorted(AccountPart::config()->get('blocks')),
            $this->controller,
            [$this->controller, $this->order],
            ['Order' => $this->order, 'SilverShopOrder' => $this]
        );

        return $this->blocks->in($place);
    }

    /**
     * The list of the customer's orders, when signed in and the shop has an account page.
     */
    public function OrdersLink(): string
    {
        if ($this->controller instanceof AccountPageController) {
            return (string) $this->controller->Link();
        }

        return Security::getCurrentUser() && AccountPage::get()->exists() ? (string) AccountPage::find_link() : '';
    }

    /**
     * "Questions about this order? Email … or call …, and mention the order number." Empty when the shop has neither.
     */
    public function Contact(): ?DBHTMLText
    {
        $shop = EmailShop::create($this->order);
        $email = $shop->Email();
        $phone = $shop->Phone();
        if ($email === '' && $phone === '') {
            return null;
        }
        $places = ['email' => '{email}', 'phone' => '{phone}'];
        $text = match (true) {
            $email !== '' && $phone !== '' => _t(
                'SilverShop\\Storefront.EmailQuestionsBoth',
                'Email {email} or call {phone}, and mention the order number.',
                $places
            ),
            $email !== '' => _t(
                'SilverShop\\Storefront.EmailQuestionsEmail',
                'Email {email} and mention the order number.',
                $places
            ),
            default => _t(
                'SilverShop\\Storefront.EmailQuestionsPhone',
                'Call {phone} and mention the order number.',
                $places
            ),
        };
        $links = [
            '{email}' => sprintf(
                '<a class="silvershop-ui-link" href="%s">%s</a>',
                Convert::raw2att($shop->QuestionLink()),
                Convert::raw2xml($email)
            ),
            '{phone}' => sprintf(
                '<a class="silvershop-ui-link" href="tel:%s">%s</a>',
                Convert::raw2att((string) preg_replace('/[^\d+]/', '', $phone)),
                Convert::raw2xml($phone)
            ),
        ];
        /** @var DBHTMLText $html */
        $html = DBField::create_field('HTMLFragment', strtr(Convert::raw2xml($text), $links));

        return $html;
    }

    /**
     * What was just done ("The order has been cancelled"), once: Text and Tone.
     */
    public function Message(): ?ArrayData
    {
        $this->message ??= AccountMessage::take() ?? false;

        return $this->message ?: null;
    }

    /**
     * The store's name and address for an order that is picked up, as safe HTML.
     */
    public function PickupStore(): ?DBHTMLText
    {
        $store = OrderDetails::singleton()->pickupStore($this->order);
        if ($store === '') {
            return null;
        }
        /** @var DBHTMLText $html */
        $html = DBField::create_field('HTMLFragment', $store);

        return $html;
    }

    /**
     * The chosen date and time (silvershop-suite/delivery-scheduling), unless as soon as possible.
     */
    public function Moment(): string
    {
        $details = OrderDetails::singleton();

        return $details->isAsap($this->order) ? '' : str_replace(' · ', ', ', $details->moment($this->order));
    }

    public function Controller(): Controller
    {
        return $this->controller;
    }

    /**
     * A new copy of core's form for this order, from the page (so it is sent to the page and checked there again).
     */
    private function actionsForm(): ?OrderActionsForm
    {
        $form = $this->controller->hasMethod('ActionsForm') ? $this->controller->ActionsForm() : null;

        return $form instanceof OrderActionsForm ? $form : null;
    }

    private function preparePayment(Form $form): Form
    {
        $fields = $form->Fields();
        $fields->removeByName(['MakePaymentHeader', 'Outstanding']);
        $method = $fields->dataFieldByName('PaymentMethod');
        if ($method instanceof OptionsetField) {
            $method->setTemplate('SilverShop/Storefront/Checkout/OptionCards');
            $method->setFieldHolderTemplate('SilverShop/Storefront/Checkout/OptionCards_holder');
        }
        $form->Actions()->fieldByName('action_dopayment')?->setTitle(_t(
            'SilverShop\\Storefront.CheckoutPayAmount',
            'Pay {amount}',
            ['amount' => OrderDetails::singleton()->money((float) $this->order->TotalOutstanding(true))]
        ));
        $form->setHTMLID('silvershop-order-pay-form');

        return $form->setTemplate('SilverShop/Storefront/Order/OrderPayForm');
    }
}
