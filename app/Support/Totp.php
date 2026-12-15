<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/** Six-digit codes from an authenticator app (RFC 6238). */
class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function newSecret(): string
    {
        return implode('', array_map(fn () => self::ALPHABET[random_int(0, 31)], range(1, 32)));
    }

    public static function code(string $secret, ?int $step = null): string
    {
        $bits = implode('', array_map(fn ($c) => str_pad(decbin(strpos(self::ALPHABET, $c)), 5, '0', STR_PAD_LEFT), str_split($secret)));
        $key = implode('', array_map(fn ($b) => chr(bindec($b)), str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8)));
        $hash = hash_hmac('sha1', pack('J', $step ?? intdiv(time(), 30)), $key, true);
        $offset = ord($hash[19]) & 15;

        return str_pad((string) ((unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF) % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /** Accepts the code before and after too, for clocks that are a little off. Each code works once. */
    public static function check(string $secret, string $code): bool
    {
        $now = intdiv(time(), 30);
        foreach ([$now, $now - 1, $now + 1] as $step) {
            if (hash_equals(static::code($secret, $step), preg_replace('/\D/', '', $code))) {
                return Cache::add('totp.'.sha1($secret).'.'.$step, 1, 120);
            }
        }

        return false;
    }
}
