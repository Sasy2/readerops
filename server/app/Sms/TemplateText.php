<?php

namespace App\Sms;

use InvalidArgumentException;

/**
 * Reads and fills the `{name}` placeholders in an SMS template text.
 */
final class TemplateText
{
    private const PLACEHOLDER = '/\{(\w+)\}/';

    /**
     * The placeholder names a text uses, each once, in order of appearance.
     *
     * @return list<string>
     */
    public static function placeholders(string $body): array
    {
        preg_match_all(self::PLACEHOLDER, $body, $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * Replace every placeholder with its value.
     *
     * @param  array<string, string>  $values  placeholder name => text
     *
     * @throws InvalidArgumentException when the text uses a placeholder with no value
     */
    public static function render(string $body, array $values): string
    {
        return (string) preg_replace_callback(
            self::PLACEHOLDER,
            fn (array $match): string => $values[$match[1]]
                ?? throw new InvalidArgumentException("No value for the {{$match[1]}} placeholder."),
            $body,
        );
    }
}
