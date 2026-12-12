<?php

namespace App\Http\Requests\Concerns;

/**
 * Strips HTML tags and surrounding spaces from the fields a request lists
 * in $plainText, before validation runs. Text is stored as plain text and
 * the frontend escapes it when rendering.
 */
trait SanitizesInput
{
    protected function prepareForValidation(): void
    {
        $clean = [];

        foreach ($this->plainText ?? [] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $clean[$field] = trim(strip_tags($this->input($field)));
            }
        }

        $this->merge($clean);
    }
}
