<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = ['group', 'key', 'label', 'value', 'type', 'sort_order'];

    /**
     * Settings the admin can edit, and the config value each one overrides.
     * The config files keep the defaults; the database wins when filled.
     *
     * Types: text, textarea, number, email, url, select (choices in OPTIONS)
     * and secret (stored encrypted, never shown again once saved).
     */
    public const DEFINITIONS = [
        'store' => [
            'shipping_fee' => ['Shipping fee (₹)', 'number', 'site.shipping.fee'],
            'free_shipping_from' => ['Free shipping on prepaid orders from (₹)', 'number', 'site.shipping.free_from'],
            'announcement' => ['Announcement line', 'text', 'site.announcement'],
        ],
        'contact' => [
            'contact_email' => ['General email', 'email', 'site.contact.email'],
            'contact_order_email' => ['Orders email', 'email', 'site.contact.order_email'],
            'contact_address' => ['Address', 'textarea', 'site.contact.address'],
            'contact_phone_1' => ['General enquiries phone', 'text', 'site.contact.phones.0.number'],
            'contact_phone_2' => ['Orders and schools phone', 'text', 'site.contact.phones.1.number'],
            'contact_phone_3' => ['Specimen copies phone', 'text', 'site.contact.phones.2.number'],
        ],
        'social' => [
            'social_instagram' => ['Instagram URL', 'url', 'site.social.Instagram'],
            'social_youtube' => ['YouTube URL', 'url', 'site.social.YouTube'],
            'social_facebook' => ['Facebook URL', 'url', 'site.social.Facebook'],
            'social_linkedin' => ['LinkedIn URL', 'url', 'site.social.LinkedIn'],
        ],
        'mail' => [
            'mail_notify_to' => ['Send enquiries and new orders to', 'email', 'site.notify_email'],
            'mail_host' => ['SMTP host', 'text', 'mail.mailers.smtp.host'],
            'mail_port' => ['SMTP port', 'number', 'mail.mailers.smtp.port'],
            'mail_encryption' => ['Encryption', 'select', null],
            'mail_username' => ['SMTP username', 'text', 'mail.mailers.smtp.username'],
            'mail_password' => ['SMTP password', 'secret', 'mail.mailers.smtp.password'],
            'mail_from_address' => ['Send emails from (address)', 'email', 'mail.from.address'],
            'mail_from_name' => ['Send emails from (name)', 'text', 'mail.from.name'],
        ],
        'payments' => [
            'razorpay_key' => ['Razorpay Key ID', 'text', 'services.razorpay.key'],
            'razorpay_secret' => ['Razorpay Key Secret', 'secret', 'services.razorpay.secret'],
            'razorpay_webhook_secret' => ['Razorpay Webhook Secret', 'secret', 'services.razorpay.webhook_secret'],
        ],
    ];

    public const OPTIONS = [
        'mail_encryption' => ['tls' => 'TLS (usually port 587)', 'ssl' => 'SSL (usually port 465)', 'none' => 'None'],
    ];

    /** Groups whose rows start empty: their defaults stay in .env and only a filled value overrides them. */
    private const START_EMPTY = ['mail', 'payments'];

    /**
     * Creates any missing setting row, filled with its current config value,
     * so the admin settings page works on a database that was never seeded.
     */
    public static function ensureRows(): void
    {
        $order = 0;
        foreach (self::DEFINITIONS as $group => $fields) {
            foreach ($fields as $key => [$label, $type, $configKey]) {
                $default = in_array($group, self::START_EMPTY, true) || ! $configKey ? '' : (string) config($configKey);
                static::firstOrCreate(['key' => $key], [
                    'group' => $group,
                    'label' => $label,
                    'type' => $type,
                    'value' => $default,
                    'sort_order' => ++$order,
                ]);
            }
        }
    }

    /** Copies saved settings over the config defaults. Called once per request. */
    public static function applyToConfig(): void
    {
        try {
            $values = Cache::rememberForever('settings.all', fn () => Schema::hasTable('settings') ? static::pluck('value', 'key')->all() : []);
        } catch (\Throwable) {
            return; // database not ready (fresh install, CI)
        }

        foreach (self::DEFINITIONS as $fields) {
            foreach ($fields as $key => [, $type, $configKey]) {
                if (! $configKey || ! isset($values[$key]) || $values[$key] === '') {
                    continue;
                }
                $value = match ($type) {
                    'number' => (int) $values[$key],
                    'secret' => static::decrypt($values[$key]),
                    default => $values[$key],
                };
                if ($value !== null) {
                    config([$configKey => $value]);
                }
            }
        }

        // SMTP saved in the admin panel takes over from the .env mailer.
        if (filled($values['mail_host'] ?? null)) {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.scheme' => ($values['mail_encryption'] ?? 'tls') === 'ssl' ? 'smtps' : 'smtp',
            ]);
        }
    }

    public static function encrypt(string $value): string
    {
        return Crypt::encryptString($value);
    }

    /** Null when the value cannot be read (APP_KEY changed): the .env value then stays in use. */
    public static function decrypt(string $value): ?string
    {
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function flush(): void
    {
        Cache::forget('settings.all');
    }
}
