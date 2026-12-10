<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Discounts\Form\GiftVoucherAmountField;
use SilverShop\Forms\AddProductForm;
use SilverShop\Forms\VariationForm;
use SilverShop\Page\CartPageController;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\CourseDates;
use SilverShop\StorefrontComponents\Card\Measure;
use SilverShop\StorefrontComponents\Card\ProductStatus;
use SilverShop\StorefrontComponents\Form\FormErrors;
use SilverStripe\CMS\Controllers\ContentController;
use SilverStripe\Control\Director;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\CheckboxSetField;
use SilverStripe\Forms\CurrencyField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormField;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\i18n\i18n;
use SilverStripe\Model\List\ArrayList;

/**
 * Core's product form on the product page. Core and the modules that add fields keep doing the work; this part fills
 * in the options from the variations, checks them and shows the form with its own template.
 *
 * @extends Extension<AddProductForm&static>
 */
class ProductFormExtension extends Extension
{
    public const TEMPLATE = 'SilverShop/Storefront/Product/ProductForm';

    public const FIELD_TEMPLATE = 'SilverShop/Storefront/Product/ProductField';

    public const OPTIONS_TEMPLATE = 'SilverShop/Storefront/Product/ProductOptions';

    public const OPTIONS_LIST_TEMPLATE = 'SilverShop/Storefront/Product/ProductOptionsList';

    private const QUANTITY = 'Quantity';

    /**
     * For the script: what to say at a field that is empty, or has a number below its minimum or above its maximum.
     */
    public const TEXT_MISSING = 'data-silvershop-product-missing';

    public const TEXT_LOW = 'data-silvershop-product-low';

    public const TEXT_HIGH = 'data-silvershop-product-high';

    /**
     * What a whole number in the quantity field stands for, like metre.
     */
    public const UNIT = 'data-silvershop-product-unit';

    protected function updateAddProductForm(): void
    {
        $form = $this->getOwner();
        $product = $this->product();
        if (!$product || !ProductPart::isEnabled()) {
            return;
        }

        $form->setRedirectToFormOnValidationError(true);
        $quantity = $form->Fields()->dataFieldByName(self::QUANTITY);
        if ($quantity instanceof NumericField) {
            $quantity->setHTML5(true)->setAttribute('inputmode', 'numeric');
            if ((int) $quantity->getAttribute('min') <= 1) {
                $minimum = _t('SilverShop\Storefront.ProductQuantityMinimum', 'Choose at least 1');
                $quantity->setAttribute('min', '1')
                    ->setAttribute(self::TEXT_MISSING, $minimum)
                    ->setAttribute(self::TEXT_LOW, $minimum);
            }
        }
        if ($this->choices()) {
            $this->addChoices($this->choices());
            $this->useWholeUnits();
        }
        ProductBundle::of($product)?->updateForm($form);
        $validator = $form->getValidator();
        if ($validator instanceof RequiredFieldsValidator) {
            $form->setValidator(ProductFormValidator::create($validator));
        }
    }

    /**
     * The form, ready to show with the part's template.
     */
    public function SilverShopProductForm(): Form
    {
        $form = $this->getOwner();
        $this->showAmounts();
        // A field that a module added to a finished form doesn't know it is required otherwise.
        $form->Fields()->setForm($form);
        // What the customer filled in, also in fields that were added after Silverstripe did this.
        $data = $form->getSessionData();
        if (is_array($data)) {
            $form->loadDataFrom($data, Form::MERGE_AS_INTERNAL_VALUE);
        }
        FormErrors::showAtFields($form);
        $this->describeFields();
        $product = $this->product();
        if ($this->choices() && $product) {
            $form->setAttribute('data-silvershop-product-variations', $this->variationData($product));
        }
        $controller = $form->getController();
        if ($product && $controller instanceof ContentController && ProductBundle::of($product)?->hasPricedChoices()) {
            // Where the script asks for the price with the choices: there are too many combinations to send along.
            $form->setAttribute('data-silvershop-product-price-link', $controller->Link('SilverShopBundlePrice'));
        }

        return $form->addExtraClass('silvershop-product-form')->setTemplate(self::TEMPLATE);
    }

    /**
     * After a normal page load (no script, or the cart part is off) back to the form, where the message is.
     */
    protected function updateAddProductFormResponse(?HTTPRequest $request, mixed &$response): void
    {
        $this->backToForm($response);
    }

    protected function updateVariationFormResponse(?HTTPRequest $request, mixed &$response): void
    {
        $this->backToForm($response);
    }

    private function backToForm(mixed &$response): void
    {
        if (
            $response === null
            && ProductPart::isEnabled()
            && !Director::is_ajax()
            && !CartPageController::config()->get('direct_to_cart_page')
        ) {
            $response = $this->getOwner()->getRequestHandler()->redirectBackToForm();
        }
    }

    /**
     * The options to choose from.
     *
     * @return ArrayList<FormField>
     */
    public function SilverShopProductChoices(): ArrayList
    {
        return $this->pick(static fn (FormField $field): bool => $field instanceof ProductChoiceField);
    }

    /**
     * What else the customer fills in: fields of other modules (engraving, the amount of a gift voucher).
     *
     * @return ArrayList<FormField>
     */
    public function SilverShopProductFields(): ArrayList
    {
        return $this->pick(static fn (FormField $field): bool
            => !$field instanceof ProductChoiceField && $field->getName() !== self::QUANTITY);
    }

    /**
     * @param callable(FormField): bool $filter
     * @return ArrayList<FormField>
     */
    private function pick(callable $filter): ArrayList
    {
        return ArrayList::create(array_values(array_filter(
            $this->getOwner()->VisibleFields()->toArray(),
            $filter
        )));
    }

    private function product(): ?Product
    {
        $controller = $this->getOwner()->getController();
        $product = $controller instanceof ContentController ? $controller->data() : null;

        return $product instanceof Product ? $product : null;
    }

    /**
     * The variations, or the dates of a course, when this form is the one to choose them in.
     */
    private function choices(): ?ProductChoices
    {
        $product = $this->product();
        $choices = $product ? ProductChoices::of($product) : null;
        $isHere = $choices?->areDates()
            ? $this->getOwner()->Fields()->dataFieldByName(CourseDates::FIELD) !== null
            : $this->getOwner() instanceof VariationForm;

        return $isHere ? $choices : null;
    }

    /**
     * Variations of a product sold by measure: whole metres, from the first that is enough.
     */
    private function useWholeUnits(): void
    {
        $product = $this->product();
        $measure = $product ? Measure::of($product) : null;
        $quantity = $this->getOwner()->Fields()->dataFieldByName(self::QUANTITY);
        if (!$measure || !$quantity instanceof NumericField) {
            return;
        }
        $minimum = (int) ceil($measure->minimum);
        $quantity->setAttribute('min', (string) $minimum)
            ->setAttribute(self::UNIT, $measure->unit)
            ->setValue($minimum);
        if ($minimum > 1) {
            $quantity->setAttribute(self::TEXT_MISSING, $measure->textLow())
                ->setAttribute(self::TEXT_LOW, $measure->textLow());
        }
        if ($measure->maximum !== null) {
            $quantity->setAttribute('max', (string) floor($measure->maximum))
                ->setAttribute(self::TEXT_HIGH, $measure->textHigh());
        }
    }

    /**
     * Our own fields under core's names. Core leaves out variations without a price of their own, although they sell
     * for the product's price.
     */
    private function addChoices(ProductChoices $choices): void
    {
        $fields = $this->getOwner()->Fields();
        $fields->removeByName('VariationOptions');
        foreach ($fields->dataFields() as $name => $field) {
            if (str_starts_with((string) $name, 'ProductAttributes[') || $name === CourseDates::FIELD) {
                $fields->removeByName($name);
            }
        }

        $validator = $this->getOwner()->getValidator();
        foreach ($choices->options() as $option => $label) {
            $field = $this->choiceField($choices, $option, $label);
            $field->setForm($this->getOwner());
            $fields->push($field);
            if ($validator instanceof RequiredFieldsValidator) {
                $validator->addRequiredField($field->getName());
            }
        }
    }

    private function choiceField(ProductChoices $choices, int $option, string $label): ProductChoiceField
    {
        $source = $choices->values($option);
        $soldOut = [];
        foreach (array_keys($source) as $value) {
            $soldOut[$value] = $choices->isValueSoldOut($option, $value);
        }
        $prices = [];
        // With one option each value is one variation, so it can say what it costs.
        if (count($choices->options()) === 1 && $choices->hasPriceRange()) {
            foreach ($choices->variations() as $row) {
                $prices[$row['values'][$option]] = ProductChoices::plain($row['price']);
            }
        }

        $name = $choices->fieldName($option);
        $field = ProductChoiceField::create($name, $label, $source, $choices->onlyValue($option));
        $field->setPrices($prices)->setSoldOut($soldOut)->setSwatches($choices->swatches());
        $field->setIsDate($choices->areDates());
        $field->setCustomValidationMessage($choices->areDates() ? $label : _t(
            'SilverShop\Storefront.ProductChoose',
            'Choose your {option}',
            ['option' => $this->inSentence($label)]
        ));

        return $field;
    }

    /**
     * An amount the customer fills in (a gift voucher) as a number, so a phone shows its number keys and a comma is
     * read the way the browser shows it: Silverstripe's own field takes "25,50" for 2550. Since 4.2.1
     * silvershop/discounts has a field of its own, which reads a number from this one just as well.
     */
    private function showAmounts(): void
    {
        $product = $this->product();
        $fields = $this->getOwner()->Fields();
        foreach ($fields->dataFields() as $name => $field) {
            if (!$field instanceof CurrencyField && !$field instanceof GiftVoucherAmountField) {
                continue;
            }
            $amount = NumericField::create($name, $field->Title())
                ->setHTML5(true)
                ->setScale(2)
                ->setValue($field->dataValue())
                ->setDescription($field->getDescription())
                ->setAttribute('inputmode', 'decimal');
            $minimum = $name === 'UnitPrice' && $product ? (float) $product->getField('MinimumAmount') : 0.0;
            if ($minimum > 0) {
                $text = _t(
                    'SilverShop\Storefront.ProductMinimumAmount',
                    'At least {amount}',
                    ['amount' => ProductChoices::plain($minimum)]
                );
                $amount->setAttribute('min', number_format($minimum, 2, '.', ''))
                    ->setAttribute(self::TEXT_LOW, $text)
                    ->setDescription($text);
            }
            $fields->replaceField($name, $amount);
        }
    }

    /**
     * A field with one input gets our own holder, so its hint and error are read out with it, and so does a list of
     * choices. Another kind, or one with a template of its own, keeps its markup.
     */
    private function describeFields(): void
    {
        foreach ($this->getOwner()->Fields()->dataFields() as $field) {
            $hasOptions = $field instanceof OptionsetField || $field instanceof CheckboxSetField;
            if ($hasOptions && !$field->getFieldHolderTemplate() && !$field->getTemplate()) {
                $field->setFieldHolderTemplate(self::OPTIONS_TEMPLATE)->setTemplate(self::OPTIONS_LIST_TEMPLATE);
                continue;
            }
            $hasOneInput = $field instanceof TextField
                || $field instanceof TextareaField
                || $field instanceof DropdownField;
            if (!$hasOneInput || $field->getFieldHolderTemplate()) {
                continue;
            }
            $field->setFieldHolderTemplate(self::FIELD_TEMPLATE);
            $ids = array_filter([
                (string) $field->getMessage() === '' ? '' : $field->ID() . '_error',
                (string) $field->getDescription() . $field->RightTitle() === '' ? '' : $field->ID() . '_hint',
            ]);
            if ($ids !== []) {
                $field->setAttribute('aria-describedby', implode(' ', $ids));
            }
            if ($field->Required() && !$field->getAttribute(self::TEXT_MISSING)) {
                // The text the server has for it.
                $field->setAttribute(self::TEXT_MISSING, $field->getCustomValidationMessage() ?: _t(
                    'SilverStripe\Forms\Form.FIELDISREQUIRED',
                    '{name} is required',
                    ['name' => '"' . strip_tags((string) $field->Title()) . '"']
                ));
            }
        }
    }

    /**
     * For the script: what each variation is made of, with its price, code, photo, whether it is sold out, and the
     * facts that depend on it. Nothing in it is about the visitor, so the page can be cached.
     */
    private function variationData(Product $product): string
    {
        $images = ProductImages::of($product);
        $variations = [];
        foreach (ProductChoices::of($product)->variations() as $row) {
            $oldPrice = ProductStatus::of($row['variation'])->oldPrice();
            $variations[] = array_filter([
                'values' => array_values($row['values']),
                'amount' => $row['price'],
                'price' => ProductChoices::plain($row['price']),
                'code' => (string) $row['variation']->InternalItemID,
                'image' => $images->number($row['variation']),
                'soldOut' => $row['isSoldOut'],
                // To be told when it is back.
                'id' => $row['isSoldOut'] ? (int) $row['variation']->ID : 0,
                'oldPrice' => $oldPrice === null ? '' : ProductChoices::plain($oldPrice),
                'facts' => ProductFacts::of($product)->ofVariation($row['variation']),
            ], static fn (mixed $value): bool => !in_array($value, ['', 0, false, []], true));
        }

        return (string) json_encode([
            'variations' => $variations,
            'labels' => [
                'soldOut' => _t('SilverShop\Storefront.SoldOut', 'Sold out'),
                'missing' => _t('SilverShop\Storefront.ProductNotCombined', 'Not in this combination'),
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * The name of an option inside a sentence: "Maat" becomes "maat", "USB" stays, and German nouns keep their capital.
     */
    private function inSentence(string $label): string
    {
        $isWord = preg_match('/^\p{Lu}(\p{Ll}|$)/u', $label) === 1;

        return $isWord && !str_starts_with(i18n::get_locale(), 'de')
            ? mb_strtolower(mb_substr($label, 0, 1)) . mb_substr($label, 1)
            : $label;
    }
}
