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
     * Types: text, textarea, code (printed on the website as it is), number, email, url, toggle, image, select (choices in OPTIONS)
     * and secret (stored encrypted, never shown again once saved).
     */
    public const DEFINITIONS = [
        'store' => [
            'shipping_fee' => ['Shipping fee (₹)', 'number', 'site.shipping.fee'],
            'free_shipping_from' => ['Free shipping on prepaid orders from (₹)', 'number', 'site.shipping.free_from'],
            'shipping_per_kg' => ['Each extra kg after the first (₹)', 'number', 'site.shipping.per_kg'],
            'return_days' => ['Days to ask for a return after delivery', 'number', 'site.return_days'],
            'cod_enabled' => ['Cash on delivery', 'toggle', 'site.cod_enabled'],
            'cod_fee' => ['Extra cash on delivery charge (₹)', 'number', 'site.shipping.cod_fee'],
            'cod_min' => ['Cash on delivery from (₹, 0 for any)', 'number', 'site.shipping.cod_min'],
            'cod_max' => ['Cash on delivery up to (₹, 0 for any)', 'number', 'site.shipping.cod_max'],
            'low_stock_at' => ['Warn when stock falls to', 'number', 'site.low_stock_at'],
            'low_stock_email' => ['Daily low stock email', 'toggle', 'site.low_stock_email'],
            'cart_reminder' => ['Remind customers of a cart they left', 'toggle', 'site.cart_reminder'],
            'invoice_gstin' => ['GSTIN on invoices', 'text', 'site.invoice.gstin'],
            'invoice_hsn' => ['HSN code on invoices', 'text', 'site.invoice.hsn'],
            'announcement_on' => ['Show the announcement bar', 'toggle', 'site.announcement_on'],
            'announcement' => ['Announcement line', 'text', 'site.announcement'],
            'maintenance' => ['Maintenance mode', 'toggle', 'site.maintenance'],
            'maintenance_text' => ['Message during maintenance', 'text', 'site.maintenance_text'],
        ],
        'cbse' => [
            'cbse_coupon' => ['Coupon shown on the CBSE page', 'text', 'site.cbse.coupon'],
        ],
        'tracking' => [
            'ga_id' => ['Google Analytics or Ads ID', 'text', 'site.tracking.ga'],
            'pixel_id' => ['Meta Pixel ID', 'text', 'site.tracking.pixel'],
            'google_verify' => ['Google Search Console code', 'text', 'site.tracking.google_verify'],
            'bing_verify' => ['Bing Webmaster code', 'text', 'site.tracking.bing_verify'],
        ],
        // Runs on the website exactly as typed, so only the owner may change it.
        'code' => [
            'code_head' => ['Header code (inside <head>)', 'code', 'site.code.head'],
            'code_body' => ['Code right after <body> opens', 'code', 'site.code.body'],
            'code_footer' => ['Footer code (before </body>)', 'code', 'site.code.footer'],
        ],
        'brand' => [
            'brand_logo' => ['Full logo', 'image', 'site.logo'],
            'brand_mark' => ['Small logo beside the name', 'image', 'site.logo_mark'],
            'brand_tagline' => ['Tagline', 'text', 'site.tagline'],
            'footer_line' => ['Line under the footer logo', 'text', 'site.footer_line'],
        ],
        'about' => [
            'about_intro' => ['Introduction', 'textarea', 'content.about.intro'],
            'about_story' => ['Our story', 'textarea', 'content.about.story'],
            'about_vision' => ['Our vision', 'textarea', 'content.about.vision'],
            'about_mission' => ['Our mission', 'textarea', 'content.about.mission'],
            'about_image' => ['Photo', 'image', 'content.about.image'],
        ],
        'sections' => [
            'show_releases' => ['New releases', 'toggle', 'home.releases.on'],
            'show_journey' => ['Journey by stage', 'toggle', 'home.journey.on'],
            'show_trending' => ['Explore our books', 'toggle', 'home.trending.on'],
            'show_inside' => ['Look inside', 'toggle', 'home.inside.on'],
            'show_early' => ['Early learning', 'toggle', 'home.early.on'],
            'show_stories' => ['Testimonials', 'toggle', 'home.stories.on'],
            'show_schools' => ['For schools', 'toggle', 'home.schools.on'],
            'show_resources' => ['Resources and blog', 'toggle', 'home.resources.on'],
        ],
        'seo' => [
            'site_full_name' => ['Store name', 'text', 'site.full_name'],
            'home_seo_title' => ['Home page title on Google', 'text', 'home.title'],
            'home_seo_description' => ['Home page description on Google', 'textarea', 'home.description'],
        ],
        'home' => [
            'home_releases_eyebrow' => ['New releases: small line', 'text', 'home.releases.eyebrow'],
            'home_releases_title' => ['New releases: heading', 'text', 'home.releases.title'],
            'home_releases_text' => ['New releases: text', 'textarea', 'home.releases.text'],
            'home_journey_eyebrow' => ['Journey by stage: small line', 'text', 'home.journey.eyebrow'],
            'home_journey_title' => ['Journey by stage: heading', 'text', 'home.journey.title'],
            'home_journey_text' => ['Journey by stage: text', 'textarea', 'home.journey.text'],
            'home_trending_eyebrow' => ['Explore our books: small line', 'text', 'home.trending.eyebrow'],
            'home_trending_title' => ['Explore our books: heading', 'text', 'home.trending.title'],
            'home_trending_text' => ['Explore our books: text', 'textarea', 'home.trending.text'],
            'home_inside_eyebrow' => ['Look inside: small line', 'text', 'home.inside.eyebrow'],
            'home_inside_title' => ['Look inside: heading', 'text', 'home.inside.title'],
            'home_inside_text' => ['Look inside: text', 'textarea', 'home.inside.text'],
            'home_early_eyebrow' => ['Early learning: small line', 'text', 'home.early.eyebrow'],
            'home_early_title' => ['Early learning: heading', 'text', 'home.early.title'],
            'home_early_text' => ['Early learning: text', 'textarea', 'home.early.text'],
            'home_stories_eyebrow' => ['Testimonials: small line', 'text', 'home.stories.eyebrow'],
            'home_stories_title' => ['Testimonials: heading', 'text', 'home.stories.title'],
            'home_stories_text' => ['Testimonials: text', 'textarea', 'home.stories.text'],
            'home_schools_eyebrow' => ['For schools: small line', 'text', 'home.schools.eyebrow'],
            'home_schools_title' => ['For schools: heading', 'text', 'home.schools.title'],
            'home_schools_text' => ['For schools: text', 'textarea', 'home.schools.text'],
            'home_resources_eyebrow' => ['Resources: small line', 'text', 'home.resources.eyebrow'],
            'home_resources_title' => ['Resources: heading', 'text', 'home.resources.title'],
            'home_resources_text' => ['Resources: text', 'textarea', 'home.resources.text'],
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
        'courier' => [
            'courier_provider' => ['Courier partner for new parcels', 'select', 'services.courier.provider'],
            'shiprocket_email' => ['Shiprocket: API user email', 'email', 'services.courier.shiprocket_email'],
            'shiprocket_password' => ['Shiprocket: API user password', 'secret', 'services.courier.shiprocket_password'],
            'shiprocket_pickup' => ['Shiprocket: pickup address name', 'text', 'services.courier.shiprocket_pickup'],
            'delhivery_token' => ['Delhivery: API token', 'secret', 'services.courier.delhivery_token'],
            'delhivery_pickup' => ['Delhivery: pickup location name', 'text', 'services.courier.delhivery_pickup'],
            'delhivery_test' => ['Delhivery: use the test account', 'toggle', 'services.courier.delhivery_test'],
            'courier_packing_grams' => ['Packing weight (grams)', 'number', 'services.courier.packing_grams'],
            'courier_length' => ['Usual box: length (cm)', 'number', 'services.courier.length'],
            'courier_breadth' => ['Usual box: width (cm)', 'number', 'services.courier.breadth'],
            'courier_height' => ['Usual box: height (cm)', 'number', 'services.courier.height'],
        ],
    ];

    public const OPTIONS = [
        'courier_provider' => ['' => 'None, tracking numbers are typed by hand', 'shiprocket' => 'Shiprocket', 'delhivery' => 'Delhivery'],
        'mail_encryption' => ['tls' => 'TLS (usually port 587)', 'ssl' => 'SSL (usually port 465)', 'none' => 'None'],
    ];

    /** Groups whose rows start empty: their defaults stay in .env and only a filled value overrides them. */
    private const START_EMPTY = ['mail', 'payments', 'tracking', 'code'];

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
                if ($type === 'toggle') {
                    $default = config($configKey) ? '1' : '0';
                }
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

    /** Keys of the passwords and tokens. They never go back to the form or into the session. @return list<string> */
    public static function secrets(): array
    {
        return array_keys(array_filter(array_merge(...array_values(self::DEFINITIONS)), fn ($field) => $field[1] === 'secret'));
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
                    'toggle' => $values[$key] === '1',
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
