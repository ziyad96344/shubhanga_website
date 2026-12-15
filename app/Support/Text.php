<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Text
{
    /** Heading typed in the admin: escaped, with *starred words* shown in the highlight style. */
    public static function heading(?string $text): HtmlString
    {
        return new HtmlString(preg_replace('/\*([^*\n]+)\*/', '<em>$1</em>', e(trim((string) $text))));
    }

    /** The same heading without the stars, for places that take plain text. */
    public static function plain(?string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', str_replace('*', '', (string) $text)));
    }

    /** Page text typed in the admin: simple formatting only, never raw HTML. */
    public static function page(?string $text): HtmlString
    {
        $cod = Cart::codEnabled();
        $text = preg_replace('/\{'.($cod ? 'nocod' : 'cod').'\}.*?\{\/'.($cod ? 'nocod' : 'cod').'\}/s', '', (string) $text);
        $text = preg_replace('/\{\/?(no)?cod\}/', '', $text);

        return new HtmlString(Str::markdown(static::amounts($text), ['html_input' => 'escape', 'allow_unsafe_links' => false]));
    }

    /** Fills {free_shipping} and {shipping_fee} with the amounts from Admin > Settings. */
    public static function amounts(?string $text): string
    {
        return strtr((string) $text, [
            '{free_shipping}' => '₹'.number_format(Cart::freeFrom()),
            '{shipping_fee}' => '₹'.number_format((int) config('site.shipping.fee')),
        ]);
    }
}
