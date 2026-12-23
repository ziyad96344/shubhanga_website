<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Couriers\Shiprocket;
use App\Support\Files;
use App\Support\Images;
use App\Support\Razorpay;
use App\Support\Shipments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public const GROUPS = [
        'store' => 'Store and shipping',
        'contact' => 'Contact details',
        'social' => 'Social links',
        'cbse' => 'CBSE landing page',
        'tracking' => 'Google and Meta tracking',
        'mail' => 'Email (SMTP)',
        'payments' => 'Payments (Razorpay)',
    ];

    /** Shown on their own page, Admin > Titles and SEO. */
    public const TITLE_GROUPS = [
        'seo' => 'Store name and Google',
        'brand' => 'Logo and tagline',
        'sections' => 'Home page sections',
        'home' => 'Home page headings',
        'about' => 'About page',
    ];

    /** Shown on its own page, Admin > Courier partner. */
    public const COURIER_GROUPS = ['courier' => 'Courier partner'];

    /** Shown on its own page, for the owner only. */
    public const CODE_GROUPS = ['code' => 'Code on every page'];

    public function index()
    {
        return $this->page(self::GROUPS, 'Settings', 'admin.settings.update');
    }

    public function titles()
    {
        return $this->page(self::TITLE_GROUPS, 'Titles and SEO', 'admin.titles.update');
    }

    public function code()
    {
        return $this->page(self::CODE_GROUPS, 'Header and footer code', 'admin.code.update');
    }

    public function courier()
    {
        return $this->page(self::COURIER_GROUPS, 'Courier partner', 'admin.courier.update');
    }

    private function page(array $groups, string $title, string $saveTo)
    {
        Setting::ensureRows();
        // In the order they are written in the model, so fields added later sit beside the ones they belong to.
        $position = array_flip(array_merge(...array_values(array_map('array_keys', Setting::DEFINITIONS))));

        return view('admin.settings', [
            'pageTitle' => $title,
            'saveTo' => route($saveTo),
            'settings' => Setting::all()->sortBy(fn ($row) => $position[$row->key] ?? PHP_INT_MAX)->groupBy('group'),
            'groups' => $groups,
            'codForced' => ! config('site.cod_enabled') && ! Razorpay::enabled(),
            'options' => Setting::OPTIONS,
            'mailer' => config('mail.default'),
            'notifyTo' => config('site.notify_email') ?: config('site.contact.email'),
            'razorpayOn' => Razorpay::enabled(),
            'razorpayMode' => str_starts_with((string) config('services.razorpay.key'), 'rzp_live_') ? 'live' : 'test',
        ]);
    }

    public function update(Request $request)
    {
        return $this->save($request, self::GROUPS);
    }

    public function updateTitles(Request $request)
    {
        return $this->save($request, self::TITLE_GROUPS);
    }

    public function updateCode(Request $request)
    {
        return $this->save($request, self::CODE_GROUPS);
    }

    public function updateCourier(Request $request)
    {
        $response = $this->save($request, self::COURIER_GROUPS);
        Shiprocket::forgetToken(); // it belongs to the account that was saved before

        return $response;
    }

    /** Signs in to the saved courier account; books nothing. */
    public function testCourier()
    {
        $key = config('services.courier.provider');
        if (! isset(Shipments::available()[$key])) {
            return back()->with('error', 'Choose a courier partner and save its details first.');
        }

        try {
            Shipments::partner($key)->check();
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', Shipments::partner($key)->name().' is connected. You can book parcels from the order page.');
    }

    private function save(Request $request, array $groups)
    {
        $definitions = array_intersect_key(Setting::DEFINITIONS, $groups);
        Setting::ensureRows();
        $rules = [];
        foreach ($definitions as $fields) {
            foreach ($fields as $key => [$label, $type]) {
                $rules[$key] = match ($type) {
                    'toggle' => ['nullable', 'boolean'],
                    'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                    'textarea' => ['nullable', 'string', 'max:3000'],
                    'code' => ['nullable', 'string', 'max:15000'],
                    'number' => ['nullable', 'integer', 'min:0', 'max:100000'],
                    'email' => ['nullable', 'email', 'max:160'],
                    'url' => ['nullable', 'url', 'max:255'],
                    'select' => ['nullable', Rule::in(array_keys(Setting::OPTIONS[$key] ?? []))],
                    'secret' => ['nullable', 'string', 'max:500'],
                    default => ['nullable', 'string', 'max:1000'],
                };
            }
        }
        if (isset($groups['store'])) {
            $rules['razorpay_key'][] = 'regex:/^rzp_(test|live)_[A-Za-z0-9]+$/';
            $rules['ga_id'][] = 'regex:/^(G|GT|AW|UA)-[A-Z0-9-]+$/i';
            $rules['pixel_id'][] = 'regex:/^\d{5,20}$/';
            $rules['google_verify'][] = $rules['bing_verify'][] = 'regex:/^[\w=-]+$/';
            $rules['invoice_gstin'][] = 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][A-Z\d]Z[A-Z\d]$/i';
            $rules['mail_port'] = ['nullable', 'integer', 'min:1', 'max:65535'];
        }

        if (isset($groups['courier'])) {
            foreach (['shiprocket' => ['shiprocket_email', 'shiprocket_password', 'shiprocket_pickup'], 'delhivery' => ['delhivery_token', 'delhivery_pickup']] as $partner => $keys) {
                foreach ($keys as $key) {
                    // A saved secret is never sent back to the form, so an empty field is fine then.
                    $saved = $definitions['courier'][$key][1] === 'secret' && filled(config($definitions['courier'][$key][2])) && ! $request->boolean("clear_{$key}");
                    if (! $saved) {
                        array_unshift($rules[$key], 'required_if:courier_provider,'.$partner);
                    }
                }
            }
            $rules['courier_packing_grams'] = ['required', 'integer', 'min:0', 'max:5000'];
            $rules['courier_length'] = $rules['courier_breadth'] = $rules['courier_height'] = ['required', 'integer', 'min:1', 'max:200'];
        }

        $data = $request->validate($rules, [
            'shiprocket_*.required_if' => 'Shiprocket needs this.',
            'delhivery_*.required_if' => 'Delhivery needs this.',
            'razorpay_key.regex' => 'A Razorpay Key ID starts with rzp_test_ or rzp_live_.',
            'ga_id.regex' => 'It looks like G-XXXXXXXXXX or AW-XXXXXXXXX.',
            'pixel_id.regex' => 'A Pixel ID has only numbers.',
            'google_verify.regex' => 'Paste only the code inside content="...", not the whole tag.',
            'bing_verify.regex' => 'Paste only the code inside content="...", not the whole tag.',
            'invoice_gstin.regex' => 'A GSTIN has 15 characters, for example 36ABCDE1234F1Z5.',
        ]);

        foreach ($definitions as $fields) {
            foreach ($fields as $key => [, $type]) {
                if ($type === 'image') {
                    if ($request->hasFile($key) && $path = Images::save($request->file($key), '/images/brand/custom/'.$key.'-'.time().'.webp', 1200)) {
                        $old = Setting::where('key', $key)->value('value');
                        Setting::where('key', $key)->update(['value' => $path]);
                        Files::remove($old);
                    }

                    continue;
                }
                if (! $request->has($key) && ! $request->boolean("clear_{$key}")) {
                    continue; // field not on the form
                }
                if ($type === 'secret') {
                    // An empty secret field keeps what is saved; the tick box clears it.
                    if ($request->boolean("clear_{$key}")) {
                        Setting::where('key', $key)->update(['value' => '']);
                    } elseif (filled($data[$key] ?? null)) {
                        Setting::where('key', $key)->update(['value' => Setting::encrypt(trim($data[$key]))]);
                    }

                    continue;
                }
                Setting::where('key', $key)->update(['value' => trim((string) ($data[$key] ?? ''))]);
            }
        }
        Setting::flush();

        return back()->with('success', 'Settings saved. The website uses them straight away.');
    }

    /** Sends a test email with the saved SMTP settings. */
    public function testMail(Request $request)
    {
        $to = $request->validate(['to' => ['required', 'email']])['to'];

        try {
            Mail::raw('This is a test email from the '.config('site.full_name', config('site.name'))." admin panel.\n\nIf you can read this, emails from the website (enquiries, orders, password resets) will be delivered.", function ($message) use ($to) {
                $message->to($to)->subject('Test email from '.config('site.name'));
            });
        } catch (\Throwable $e) {
            return back()->with('error', 'The email could not be sent: '.str($e->getMessage())->limit(220));
        }

        return back()->with('success', config('mail.default') === 'log'
            ? 'No SMTP server is set, so the email was only written to the log file. Fill in the SMTP host to send real emails.'
            : "Test email sent to {$to}. Check the inbox (and spam folder).");
    }
}
