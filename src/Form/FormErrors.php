<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Form;

use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormField;

/**
 * Each error of a refused form at its own field.
 */
final class FormErrors
{
    /**
     * Silverstripe puts the errors of a refused form on its fields while it creates the form. Fields that another
     * module adds after that (a VAT number, gift options, a delivery time, engraving) don't exist yet at that moment,
     * so their errors end up on the form as a whole. Move those to their field.
     */
    public static function showAtFields(Form $form): void
    {
        $remaining = [];
        $moved = false;
        foreach ($form->getSessionValidationResult()?->getMessages() ?? [] as $message) {
            $name = (string) $message['fieldName'];
            $field = $name === '' ? null : $form->Fields()->dataFieldByName($name);
            if ($field === null) {
                $remaining[] = $message;
            } elseif ((string) $field->getMessage() === '') {
                $field->setMessage($message['message'], $message['messageType'], $message['messageCast']);
                $moved = true;
            }
        }
        if ($moved) {
            $form->setMessage('');
            foreach ($remaining as $message) {
                $form->appendMessage($message['message'], $message['messageType'], $message['messageCast'], true);
            }
        }

        foreach (self::refusedFields($form) as $field) {
            $field->setAttribute('aria-invalid', 'true');
        }
    }

    /**
     * @return list<FormField>
     */
    public static function refusedFields(Form $form): array
    {
        return array_values(array_filter(
            $form->Fields()->dataFields(),
            static fn (FormField $field): bool => $field->getMessageType() !== 'good'
                && trim(strip_tags((string) $field->getMessage())) !== ''
        ));
    }
}
