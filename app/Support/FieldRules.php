<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * One set of rules for the fields people type into on the website: names,
 * mobile numbers, emails, addresses, PIN codes and the like. The enquiry
 * forms, the checkout and the CBSE page all use it, and resources/js/
 * modules/validate.js checks the same rules in the browser.
 */
class FieldRules
{
    private const LETTERS = "regex:/^\\p{L}[\\p{L} .'-]*$/u";

    /** Rules for each kind of field, without required/nullable. */
    public static function for(string $kind): array
    {
        return match ($kind) {
            'name' => ['string', 'min:2', 'max:120', self::LETTERS],
            'city' => ['string', 'min:2', 'max:80', self::LETTERS],
            'phone' => ['regex:/^[6-9]\d{9}$/', 'not_regex:/^(\d)\1{9}$/'],
            'email' => ['email:rfc', 'max:160', 'regex:/\.[a-z]{2,}$/i'],
            'address' => ['string', 'min:10', 'regex:/\p{L}/u'],
            'pincode' => ['regex:/^[1-9]\d{5}$/'],
            'gst' => ['regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][A-Z\d]Z[A-Z\d]$/'],
            'message' => ['string', 'min:10', 'regex:/\p{L}/u'],
            'text' => ['string', 'min:2', 'regex:/\p{L}/u'],
            default => [],
        };
    }

    /** Friendly messages for the rules above, for every field of each kind. */
    public static function messages(array $kinds): array
    {
        $text = [
            'name' => ['min' => 'Name is too short.', 'regex' => 'Use letters only, without numbers or symbols.'],
            'city' => ['min' => 'Enter a valid city name.', 'regex' => 'Enter a valid city name.'],
            'phone' => ['regex' => 'Enter a 10 digit mobile number starting with 6, 7, 8 or 9.', 'not_regex' => 'Enter a real mobile number.'],
            'email' => ['email' => 'Enter a valid email, like name@gmail.com.', 'regex' => 'Enter a valid email, like name@gmail.com.'],
            'address' => ['min' => 'Add more detail: house number, street and area.', 'regex' => 'Add the street or area name.'],
            'pincode' => ['regex' => 'Enter a 6 digit PIN code.'],
            'gst' => ['regex' => 'Enter a valid 15 character GST number, like 36ABCDE1234F1Z5.'],
            'message' => ['min' => 'Please write a little more (at least 10 characters).', 'regex' => 'Please write your message in words.'],
            'text' => ['min' => 'This is too short.', 'regex' => 'Please use words here.'],
        ];

        $messages = [];
        foreach ($kinds as $field => $kind) {
            foreach ($text[$kind] ?? [] as $rule => $message) {
                $messages["$field.$rule"] = $message;
            }
        }

        return $messages;
    }

    /**
     * Tidies what people type before it is checked: spaces trimmed and
     * collapsed, +91 or 0 taken off mobile numbers, emails in lower case,
     * GST numbers in capitals.
     */
    public static function tidy(Request $request, array $kinds): void
    {
        $clean = [];
        foreach ($kinds as $field => $kind) {
            $value = $request->input($field);
            if (! is_string($value)) {
                continue;
            }
            $clean[$field] = match ($kind) {
                'phone' => self::phone($value),
                'email' => strtolower(trim($value)),
                'pincode' => preg_replace('/\s+/', '', $value),
                'gst' => strtoupper(preg_replace('/\s+/', '', $value)),
                'address', 'message' => trim($value),
                default => trim(preg_replace('/\s+/', ' ', $value)),
            };
        }
        $request->merge($clean);
    }

    private static function phone(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value);

        return preg_match('/^(91|0)\d{10}$/', $digits) ? substr($digits, -10) : $digits;
    }
}
