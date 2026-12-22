<?php

namespace App\Support;

class TemplateRenderer
{
    public const PLACEHOLDERS = ['student_name', 'subject', 'section', 'term', 'term_grade', 'status_label', 'actions'];

    /** @param array<string, string|int|float|null> $values */
    public function render(string $template, array $values): string
    {
        $replacements = [];

        foreach (self::PLACEHOLDERS as $placeholder) {
            if (array_key_exists($placeholder, $values)) {
                $replacements['{'.$placeholder.'}'] = (string) ($values[$placeholder] ?? '');
            }
        }

        return strtr($template, $replacements);
    }
}
