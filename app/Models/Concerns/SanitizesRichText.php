<?php

namespace App\Models\Concerns;

use App\Services\RichTextSanitizer;

trait SanitizesRichText
{
    public function setAttribute($key, $value)
    {
        if (in_array($key, $this->richTextFields(), true) && $value !== null) {
            $value = app(RichTextSanitizer::class)->sanitize((string) $value);
        }
        return parent::setAttribute($key, $value);
    }

    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);
        return in_array($key, $this->richTextFields(), true) && $value !== null
            ? app(RichTextSanitizer::class)->sanitize((string) $value)
            : $value;
    }
}
