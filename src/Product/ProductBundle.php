<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverShop\StorefrontComponents\Card\Bundle;
use SilverStripe\Forms\CheckboxSetField;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\OptionsetField;
use SilverStripe\Forms\SelectField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;

/**
 * A bundle (silvershop-suite/product-bundles) on its page: what is in it, and its choices in the module's own form. The
 * module says how many of a group to choose and adds them; this part shows that at each group, checks it there, and
 * marks what is sold out. The prices are those of {@see Bundle}.
 */
final class ProductBundle
{
    /**
     * For the script: how many to choose.
     */
    public const MINIMUM = 'data-silvershop-product-minimum';

    public const MAXIMUM = 'data-silvershop-product-maximum';

    /**
     * @var \WeakMap<Bundle, self>|null
     */
    private static ?\WeakMap $bundles = null;

    /**
     * @var ArrayList<ArrayData>
     */
    private ArrayList $contents;

    /**
     * @var array<string, array{title: string, minimum: int, maximum: int, items: ArrayList<ArrayData>}> by field name
     */
    private array $choices;

    private function __construct(private readonly Bundle $bundle)
    {
        $this->contents = $this->describe($bundle->contents());
        $this->choices = array_map(
            fn (array $choice): array => ['items' => $this->describe($choice['items'])] + $choice,
            $bundle->choices()
        );
    }

    /**
     * Null for a product that isn't a bundle.
     */
    public static function of(Product $product): ?self
    {
        $bundle = Bundle::of($product);
        self::$bundles ??= new \WeakMap();

        return $bundle ? self::$bundles[$bundle] ??= new self($bundle) : null;
    }

    /**
     * What is always in it: each with Quantity, Title, Link, Image, Price and IsSoldOut.
     *
     * @return ArrayList<ArrayData>
     */
    public function contents(): ArrayList
    {
        return $this->contents;
    }

    /**
     * What there is to choose from: Title, Hint (how many) and Items, as above.
     *
     * @return ArrayList<ArrayData>
     */
    public function choices(): ArrayList
    {
        $choices = ArrayList::create();
        foreach ($this->choices as $choice) {
            $choices->push(ArrayData::create([
                'Title' => $choice['title'],
                'Hint' => $this->howMany($choice['minimum'], $choice['maximum']),
                'Items' => $choice['items'],
            ]));
        }

        return $choices;
    }

    public function hasSavings(): bool
    {
        return $this->bundle->hasSavings();
    }

    /**
     * Whether something can be chosen that changes the price.
     */
    public function hasPricedChoices(): bool
    {
        foreach ($this->bundle->choices() as $choice) {
            if (array_filter(array_column($choice['items'], 'price')) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * What it costs with these choices, as text, for the page and the script: price, whether that is only where it
     * starts (isFrom), and what the same products cost one by one ("Separately €47", or nothing).
     *
     * @param array<string, mixed> $chosen IDs by field name, as the form sends them
     * @return array{price: string, isFrom: bool, separately: string}
     */
    public function price(array $chosen = []): array
    {
        ['price' => $price, 'highest' => $highest, 'separately' => $separately] = $this->bundle->price($chosen);

        return [
            'price' => ProductChoices::plain($price),
            'isFrom' => $price < $highest,
            'separately' => $separately === null ? '' : _t(
                'SilverShop\Storefront.BundleSeparately',
                'Separately {amount}',
                ['amount' => ProductChoices::plain($separately)]
            ),
        ];
    }

    /**
     * The module's fields, in our order: one to choose is a choice between them, what is sold out can't be chosen, and
     * how many is said below the name.
     */
    public function updateForm(Form $form): void
    {
        $previous = '';
        foreach ($this->choices as $name => $choice) {
            $field = $form->Fields()->dataFieldByName($name);
            if (!$field instanceof SelectField) {
                continue;
            }
            if ($previous !== '') {
                $form->Fields()->removeByName($name);
                $form->Fields()->insertAfter($previous, $field);
            }
            $previous = $name;
            ['minimum' => $minimum, 'maximum' => $maximum] = $choice;
            if ($field instanceof CheckboxSetField && $minimum === 1 && $maximum === 1) {
                $field = OptionsetField::create($name);
                $form->Fields()->replaceField($name, $field);
                $validator = $form->getValidator();
                if ($validator instanceof RequiredFieldsValidator) {
                    $validator->addRequiredField($name);
                }
                $field->setForm($form);
            } elseif ($field instanceof CheckboxSetField) {
                $field->setAttribute(self::MINIMUM, $minimum)->setAttribute(self::MAXIMUM, $maximum);
            }

            $source = [];
            $soldOut = [];
            foreach ($choice['items'] as $item) {
                $source[$item->ID] = $this->label($item);
                if ($item->IsSoldOut) {
                    $soldOut[] = $item->ID;
                }
            }
            $howMany = $this->howMany($minimum, $maximum);
            $field->setTitle($choice['title'])
                ->setSource($source)
                ->setDisabledItems($soldOut)
                ->setDescription($howMany)
                ->setCustomValidationMessage($howMany);
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string> by field name
     */
    public function errors(array $data): array
    {
        $errors = [];
        foreach ($this->choices as $name => ['minimum' => $minimum, 'maximum' => $maximum]) {
            $count = count(array_filter((array) ($data[$name] ?? [])));
            if ($count < $minimum || ($maximum > 0 && $count > $maximum)) {
                $errors[$name] = $this->howMany($minimum, $maximum);
            }
        }

        return $errors;
    }

    /**
     * @param array<int, array<string, mixed>> $parts see {@see Bundle}
     * @return ArrayList<ArrayData>
     */
    private function describe(array $parts): ArrayList
    {
        $list = ArrayList::create();
        foreach ($parts as $part) {
            /** @var Product|Variation $buyable */
            $buyable = $part['buyable'];
            $product = $buyable instanceof Variation ? $buyable->Product() : $buyable;
            $names = $buyable instanceof Variation ? $buyable->AttributeValues()->column('Value') : [];
            $list->push(ArrayData::create([
                'ID' => $part['id'],
                'Quantity' => $part['quantity'],
                'Title' => implode(', ', [(string) $product->Title, ...$names]),
                'Link' => (string) $product->Link(),
                'Image' => $buyable->Image()?->exists() ? $buyable->Image() : $product->Image(),
                'Price' => ProductChoices::price($part['price']),
                'IsSoldOut' => !$part['isAvailable'],
            ]));
        }

        return $list;
    }

    private function label(ArrayData $item): string
    {
        $label = ($item->Quantity > 1 ? $item->Quantity . ' × ' : '') . $item->Title;

        return $item->IsSoldOut
            ? $label . ' – ' . _t('SilverShop\Storefront.SoldOut', 'Sold out')
            // The plus stays with its price at the end of a line.
            : $label . " (+\u{00A0}" . ProductChoices::plain((float) $item->Price->getValue()) . ')';
    }

    private function howMany(int $minimum, int $maximum): string
    {
        $counts = ['minimum' => $minimum, 'maximum' => $maximum];

        return match (true) {
            $minimum < 1 && $maximum < 1 => '',
            $minimum < 1 => _t('SilverShop\Storefront.BundleChooseUpTo', 'Choose up to {maximum}', $counts),
            $maximum < 1 => _t('SilverShop\Storefront.BundleChooseAtLeast', 'Choose at least {minimum}', $counts),
            $minimum === $maximum => _t('SilverShop\Storefront.BundleChoose', 'Choose {minimum}', $counts),
            default => _t('SilverShop\Storefront.BundleChooseRange', 'Choose {minimum} to {maximum}', $counts),
        };
    }
}
