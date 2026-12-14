<?php

namespace Otomaties\CarmanClient\Livewire\Concerns;

/**
 * Validation messages translated with WordPress, instead of Laravel's English language files.
 * Laravel replaces the placeholders: :Attribute is the capitalized field name, :max, :min and :date the rule parameters.
 */
trait TranslatesValidationMessages
{
    protected function messages(): array
    {
        return [
            /* translators: :Attribute: field name, keep the placeholder as is */
            'required' => __(':Attribute is required.', 'otomaties-carman-client'),
            /* translators: :Attribute: field name, keep the placeholder as is */
            'accepted' => __(':Attribute must be accepted.', 'otomaties-carman-client'),
            /* translators: :Attribute: field name, keep the placeholder as is */
            'email' => __(':Attribute must be a valid email address.', 'otomaties-carman-client'),
            /* translators: :attribute: field name, keep the placeholder as is */
            'in' => __('The selected :attribute is not valid.', 'otomaties-carman-client'),
            /* translators: :Attribute: field name, keep the placeholder as is */
            'date' => __(':Attribute is not a valid date.', 'otomaties-carman-client'),
            /* translators: :Attribute: field name, :date: other field name, keep the placeholders as is */
            'after_or_equal' => __(':Attribute must be on or after the :date.', 'otomaties-carman-client'),
            /* translators: :Attribute: field name, keep the placeholder as is */
            'pickupDate.after_or_equal' => __(':Attribute cannot be in the past.', 'otomaties-carman-client'),
            /* translators: :Attribute: field name, keep the placeholder as is */
            'string' => __(':Attribute must be text.', 'otomaties-carman-client'),
            /* translators: :Attribute: field name, keep the placeholder as is */
            'integer' => __(':Attribute must be a whole number.', 'otomaties-carman-client'),
            /* translators: :Attribute: field name, keep the placeholder as is */
            'array' => __(':Attribute is not valid.', 'otomaties-carman-client'),
            /* translators: :Attribute: field name, :min: minimum, keep the placeholders as is */
            'min' => __(':Attribute must be at least :min.', 'otomaties-carman-client'),
            /* translators: :Attribute: field name, :max: maximum number of characters, keep the placeholders as is */
            'max' => __(':Attribute may not be longer than :max characters.', 'otomaties-carman-client'),
        ];
    }
}
