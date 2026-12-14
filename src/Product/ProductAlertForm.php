<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Page\Product;
use SilverShop\Page\ProductController;
use SilverShop\StorefrontComponents\Card\ProductStatus;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Core\Validation\ValidationException;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\EmailField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;

/**
 * "Email me when it's back" for silvershop-suite/stock-alerts, which has the alerts but no form: an email address, and
 * which size when there are more. The module decides about spam, how often, and whether the address has to be confirmed
 * first; its answer is shown here, at the field when it refuses. Without the script that answer would be lost.
 *
 * The address is never filled in for a customer who is logged in: on a cached page everybody would see it.
 */
class ProductAlertForm extends Form
{
    public const NAME = 'SilverShopAlertForm';

    private const MODULE = 'SilverShop\StockAlerts\Control\StockAlertController';

    private const SERVICE = 'SilverShop\StockAlerts\Service\StockAlertService';

    private const HONEYPOT = 'SilverShop\StockAlerts\Spam\HoneypotSpamProtector';

    private const EMAIL = 'Email';

    private const VARIATION = 'VariationID';

    /**
     * Sold out: the variations, or the product itself when it has none.
     *
     * @var array<int, string> name by ID
     */
    private array $soldOut = [];

    private Product $product;

    public function __construct(ProductController $page)
    {
        $product = $page->data();
        if (!$product instanceof Product) {
            throw new \InvalidArgumentException('The alert form needs a product page.');
        }
        $this->product = $product;
        $choices = ProductChoices::of($this->product);
        foreach ($choices->variations() as $row) {
            if ($row['isSoldOut']) {
                $this->soldOut[(int) $row['variation']->ID] = $choices->nameOf($row['values']);
            }
        }
        $email = _t('SilverShop\Storefront.AlertEmailMissing', 'Fill in an email address');
        $fields = FieldList::create(
            EmailField::create(self::EMAIL, _t('SilverShop\Storefront.AlertEmail', 'Email address'))
                ->setAttribute('autocomplete', 'email')
                ->setAttribute(ProductFormExtension::TEXT_MISSING, $email)
                ->setCustomValidationMessage($email)
        );
        if ($choices->exist()) {
            // Sent for one that is just back: not an error.
            $source = $page->getRequest()->isPOST() ? $this->names($choices) : $this->soldOut;
            $fields->unshift($this->variationField($choices, $source));
        }

        parent::__construct(
            $page,
            self::NAME,
            $fields,
            FieldList::create(FormAction::create('notify', _t('SilverShop\Storefront.NotifyMe', 'Notify me'))),
            RequiredFieldsValidator::create($choices->exist() ? [self::VARIATION, self::EMAIL] : [self::EMAIL])
        );
        $this->setRedirectToFormOnValidationError(true);
        $this->addExtraClass('silvershop-product-alert');
        $this->setTemplate('SilverShop/Storefront/Product/ProductAlertForm');
        if ($page->getRequest()->isAjax()) {
            // The script shows the answer itself: nothing of an earlier try may turn up on the next page.
            $this->clearMessage();
        }
    }

    /**
     * Whether the module is there and turned on.
     */
    public static function isAvailable(ProductController $page): bool
    {
        return $page->hasMethod('StockAlertSubscribeLink')
            && class_exists(self::MODULE)
            && Config::inst()->get(self::SERVICE, 'back_in_stock_enabled') !== false;
    }

    public function hasSoldOut(): bool
    {
        return $this->soldOut !== [] || ProductStatus::of($this->product)->isSoldOut();
    }

    /**
     * With a product that can be bought it waits for a choice that is sold out. Without the script it can't, so the
     * stylesheet shows it then.
     */
    public function IsWaiting(): bool
    {
        return ProductPart::config()->get('js')
            && ProductStatus::of($this->product)->canPurchase()
            && (string) $this->getMessage() === ''
            && $this->getSessionData() === null;
    }

    /**
     * Whether the module took it: then there is nothing left to fill in.
     */
    public function IsSent(): bool
    {
        return in_array($this->getMessageType(), [ValidationResult::TYPE_GOOD, ValidationResult::TYPE_INFO], true);
    }

    public function IsForDate(): bool
    {
        return ProductChoices::of($this->product)->areDates();
    }

    /**
     * A field that only a robot fills in.
     */
    public function Honeypot(): string
    {
        return (string) Config::inst()->get(self::HONEYPOT, 'honeypot_field');
    }

    /**
     * @param array<string, mixed> $data
     */
    public function notify(array $data, Form $form, HTTPRequest $request): HTTPResponse
    {
        $variation = (int) ($data[self::VARIATION] ?? 0);
        $isSoldOut = $variation ? isset($this->soldOut[$variation]) : $this->hasSoldOut();
        $answer = $isSoldOut ? $this->send($data, $request) : [
            'ok' => true,
            'state' => 'confirmed',
            'message' => _t('SilverShop\Storefront.AlertAvailable', 'It can be ordered again'),
        ];
        $message = (string) ($answer['message'] ?? '');
        if (!($answer['ok'] ?? false)) {
            throw ValidationException::create(ValidationResult::create()->addFieldError(self::EMAIL, $message));
        }

        // Not done yet while the customer has to confirm the address.
        $type = $answer['state'] === 'confirmed' ? ValidationResult::TYPE_GOOD : ValidationResult::TYPE_INFO;
        if ($request->isAjax()) {
            return HTTPResponse::create((string) json_encode(['message' => $message, 'type' => $type]))
                ->addHeader('Content-Type', 'application/json; charset=utf-8');
        }
        $this->sessionMessage($message, $type);

        return $this->getRequestHandler()->redirectBackToForm();
    }

    /**
     * To the module's own address, with everything that was sent: its check for spam may look at more.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function send(array $data, HTTPRequest $request): array
    {
        $alert = new HTTPRequest('POST', 'stock-alert/subscribe', [], [
            'email' => trim((string) $data[self::EMAIL]),
            'ProductID' => (int) $this->product->ID,
            'VariationID' => (int) ($data[self::VARIATION] ?? 0),
            'Source' => 'pdp',
            'Type' => 'BackInStock',
        ] + $data);
        $alert->addHeader('Accept', 'application/json');
        $alert->setSession($request->getSession());
        $alert->setIP($request->getIP());

        return (array) json_decode((string) Injector::inst()->create(self::MODULE)->subscribe($alert)->getBody(), true);
    }

    /**
     * @param array<int, string> $source
     */
    private function variationField(ProductChoices $choices, array $source): DropdownField
    {
        $title = implode(', ', $choices->options());
        $missing = $choices->areDates()
            ? $title
            : _t('SilverShop\Storefront.AlertChoose', 'Choose which one');
        $only = count($source) === 1 ? array_key_first($source) : null;

        return DropdownField::create(self::VARIATION, $title, $source, $only)
            ->setEmptyString($missing)
            ->setTemplate('SilverShop/Storefront/Product/ProductSelect')
            ->setCustomValidationMessage($missing)
            ->setAttribute(ProductFormExtension::TEXT_MISSING, $missing);
    }

    /**
     * @return array<int, string> name by ID
     */
    private function names(ProductChoices $choices): array
    {
        $names = [];
        foreach ($choices->variations() as $row) {
            $names[(int) $row['variation']->ID] = $choices->nameOf($row['values']);
        }

        return $names;
    }
}
