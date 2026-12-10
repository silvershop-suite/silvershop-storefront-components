<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverShop\Model\Variation\AttributeValue;
use SilverStripe\ORM\DataObject;

/**
 * The colours of silvershop-suite/colors as something to draw a dot with. Without that module no value has one.
 */
final class Swatches
{
    /**
     * @param iterable<AttributeValue> $values
     * @return array<int, string> "#1f5f4a" by the ID of the value; only for values that have a colour
     */
    public static function of(iterable $values): array
    {
        $ids = [];
        foreach ($values as $value) {
            if ($value->hasMethod('getSwatch')) {
                $ids[$value::class][] = (int) $value->ID;
            }
        }

        $swatches = [];
        foreach ($ids as $class => $classIDs) {
            // One query: a value that came along with its variation would look up its colour by itself.
            foreach (DataObject::get($class)->byIDs($classIDs) as $value) {
                $swatch = (string) $value->obj('Swatch');
                // It goes into the page as a drawing's colour, so nothing else than a colour.
                if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $swatch) === 1) {
                    $swatches[(int) $value->ID] = $swatch;
                }
            }
        }

        return $swatches;
    }
}
