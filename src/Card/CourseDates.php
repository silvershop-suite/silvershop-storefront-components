<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Card;

use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;

/**
 * The dates of a course (silvershop-suite/courses): variations of the product with a day and a place, and a number of
 * seats that silvershop/stock keeps. Only those to come: a seat left on a date that has been can't be booked.
 */
final class CourseDates
{
    /**
     * The field in the module's form.
     */
    public const FIELD = 'SessionID';

    /**
     * @var \WeakMap<Product, list<Variation>>|null
     */
    private static ?\WeakMap $products = null;

    /**
     * Null for another kind of product, and for a course without fixed dates.
     *
     * @return list<Variation>|null
     */
    public static function of(Product $product): ?array
    {
        if (
            !$product->hasMethod('UpcomingSessions')
            || !$product->hasMethod('hasBookableSessions')
            || !$product->hasBookableSessions()
        ) {
            return null;
        }
        self::$products ??= new \WeakMap();
        if (!isset(self::$products[$product])) {
            /** @var list<Variation> $dates */
            $dates = array_values($product->UpcomingSessions()->toArray());
            self::$products[$product] = $dates;
        }

        return self::$products[$product];
    }

    /**
     * Whether this is a date, or a course with dates.
     */
    public static function isOne(Product|Variation $buyable): bool
    {
        $product = $buyable instanceof Variation ? $buyable->Product() : $buyable;

        return $product instanceof Product && self::of($product) !== null;
    }

    /**
     * The day, time and place, as the module writes them. Its own form also promises a waiting list for a full date,
     * which is only there with another module.
     */
    public static function name(Variation $date): string
    {
        return implode(' · ', array_filter([
            (string) $date->getTitle(),
            $date->hasMethod('getFormatLabel') ? (string) $date->getFormatLabel() : '',
        ]));
    }

    public static function title(): string
    {
        return _t('SilverShop\Storefront.CourseDate', 'Choose a date');
    }
}
