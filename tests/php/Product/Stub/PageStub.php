<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\ORM\FieldType\DBField;

/**
 * Stands in on the product page for stock-alerts, wishlist and reviews. Their templates are in the test theme.
 */
class PageStub extends Extension implements TestOnly
{
    public static bool $hasWishlist = false;

    private static array $allowed_actions = ['ReviewForm'];

    public function StockAlertSubscribeLink(): string
    {
        return '/stock-alert/subscribe';
    }

    public function StockAlertExtraFields(): DBField
    {
        return DBField::create_field('HTMLFragment', '<input type="hidden" name="Captcha" value="abc">');
    }

    /**
     * The module fills in who is logged in; this part must not use it.
     */
    public function StockAlertEmailPrefill(): string
    {
        return 'customer@example.com';
    }

    public function WishlistEnabled(): bool
    {
        return self::$hasWishlist;
    }

    public function WishlistLink(): string
    {
        return 'wishlist/toggle';
    }

    public function WishlistToggleLink(): string
    {
        return '/wishlist/toggle';
    }

    public function ReviewForm(): Form
    {
        $form = Form::create(
            $this->getOwner(),
            'ReviewForm',
            FieldList::create(TextField::create('AuthorName', 'Name')),
            FieldList::create(FormAction::create('doPostReview', 'Send')),
            RequiredFieldsValidator::create(['AuthorName'])
        );
        $this->getOwner()->extend('updateReviewForm', $form);

        return $form;
    }
}
