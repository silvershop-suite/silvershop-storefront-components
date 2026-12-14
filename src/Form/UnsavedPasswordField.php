<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Form;

use SilverStripe\Forms\PasswordField;
use SilverStripe\ORM\DataObjectInterface;

/**
 * A password that a form checks, but never saves into the record: the current password before a change. Its
 * autocomplete value stays as set.
 */
class UnsavedPasswordField extends PasswordField
{
    /**
     * Core turns autocomplete off for every password; this one says what it is, for a password manager.
     *
     * @return array<string, mixed>
     */
    public function getAttributes()
    {
        $attributes = parent::getAttributes();
        $wanted = $this->attributes['autocomplete'] ?? null;
        if (is_string($wanted) && $wanted !== '') {
            $attributes['autocomplete'] = $wanted;
        }

        return $attributes;
    }

    public function saveInto(DataObjectInterface $record): void
    {
    }
}
