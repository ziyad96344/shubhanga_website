<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public const GROUPS = [
        'store' => 'Store and shipping',
        'contact' => 'Contact details',
        'social' => 'Social links',
        'mail' => 'Email (SMTP)',
        'payments' => 'Payments (Razorpay)',
    ];

    public function index()
    {
        Setting::ensureRows();

        return view('admin.settings', [
            'settings' => Setting::orderBy('sort_order')->get()->groupBy('group'),
            'groups' => self::GROUPS,
            'options' => Setting::OPTIONS,
            'mailer' => config('mail.default'),
            'notifyTo' => config('site.notify_email') ?: config('site.contact.email'),
            'razorpayOn' => \App\Support\Razorpay::enabled(),
            'razorpayMode' => str_starts_with((string) config('services.razorpay.key'), 'rzp_live_') ? 'live' : 'test',
        ]);
    }

    public function update(Request $request)
    {
        Setting::ensureRows();
        $rules = [];
        foreach (Setting::DEFINITIONS as $fields) {
            foreach ($fields as $key => [$label, $type]) {
                $rules[$key] = match ($type) {
                    'number' => ['nullable', 'integer', 'min:0', 'max:100000'],
                    'email' => ['nullable', 'email', 'max:160'],
                    'url' => ['nullable', 'url', 'max:255'],
                    'select' => ['nullable', Rule::in(array_keys(Setting::OPTIONS[$key] ?? []))],
                    'secret' => ['nullable', 'string', 'max:500'],
                    default => ['nullable', 'string', 'max:1000'],
                };
            }
        }
        $rules['razorpay_key'][] = 'regex:/^rzp_(test|live)_[A-Za-z0-9]+$/';
        $rules['mail_port'] = ['nullable', 'integer', 'min:1', 'max:65535'];

        $data = $request->validate($rules, [
            'razorpay_key.regex' => 'A Razorpay Key ID starts with rzp_test_ or rzp_live_.',
        ]);

        foreach (Setting::DEFINITIONS as $fields) {
            foreach ($fields as $key => [, $type]) {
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
            Mail::raw("This is a test email from the ".config('site.full_name', config('site.name'))." admin panel.\n\nIf you can read this, emails from the website (enquiries, orders, password resets) will be delivered.", function ($message) use ($to) {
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
