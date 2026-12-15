<?php

namespace App\Models;

use App\Http\Controllers\CheckoutController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Website text the store team edits: pages, blog articles, menus, FAQ,
 * testimonials, order desks, downloads and shipping zones. They share one
 * table and one admin screen; KINDS says which fields each one has.
 */
class Content extends Model
{
    /**
     * kind => [plural, singular, title label, area, help, fields]
     * field => [label, type, rules, help]. `slug` is a field type of its own.
     */
    public const KINDS = [
        'page' => ['Pages', 'page', 'Title', 'content', 'Policies open at /policies/..., every other page at /pages/... Add a page to the header or footer under Menus.', [
            'slug' => ['Web address', 'slug'],
            'policy' => ['Policy', 'toggle', null, 'Listed beside the other policies and linked from /policies/...'],
            'body' => ['Text', 'markdown', 'required|string|max:60000', 'Start a line with ## for a heading, - for a list, **bold**. {free_shipping} and {shipping_fee} fill in the amounts from Settings. Text between {cod} and {/cod} shows only while cash on delivery is on, {nocod} and {/nocod} only while it is off.'],
            'seo_title' => ['SEO title', 'text', 'nullable|string|max:160'],
            'seo_description' => ['SEO description', 'textarea', 'nullable|string|max:320'],
        ]],
        'post' => ['Blog', 'article', 'Title', 'content', null, [
            'slug' => ['Web address', 'slug'],
            'tag' => ['Topic', 'text', 'nullable|string|max:40'],
            'date' => ['Date', 'date', 'nullable|date', 'An article dated in the future appears on that day.'],
            'image' => ['Photo', 'image'],
            'excerpt' => ['Short summary', 'textarea', 'required|string|max:320'],
            'body' => ['Article', 'markdown', 'required|string|max:60000', 'Leave an empty line between paragraphs. ## starts a heading, - a list, **bold**.'],
            'seo_title' => ['SEO title', 'text', 'nullable|string|max:160'],
            'seo_description' => ['SEO description', 'textarea', 'nullable|string|max:320'],
        ]],
        'menu' => ['Menus', 'link', 'Text', 'content', 'Links in the header and footer.', [
            'place' => ['Where', 'select', 'required', null, ['header' => 'Header', 'mobile' => 'Mobile menu only', 'schools' => 'Footer: For schools', 'company' => 'Footer: Company']],
            'url' => ['Link', 'text', 'required|string|max:255|regex:~^(https?://|/(?!/)|#books$)\S*$~i', 'A page on this site starts with /, for example /pages/offers. #books opens the book menu.'],
        ]],
        'faq' => ['FAQ', 'question', 'Question', 'content', null, [
            'answer' => ['Answer', 'textarea', 'required|string|max:3000'],
        ]],
        'testimonial' => ['Testimonials', 'testimonial', 'Name', 'content', 'Shown on the home page. Only add words a real person gave you permission to use.', [
            'role' => ['Role or place', 'text', 'nullable|string|max:120'],
            'quote' => ['What they said', 'textarea', 'required|string|max:600'],
        ]],
        'desk' => ['Order desks', 'order desk', 'Name', 'content', 'Shown on the Order from your region page.', [
            'city' => ['City', 'text', 'required|string|max:80'],
            'state' => ['Region', 'text', 'required|string|max:80'],
            'address' => ['Address', 'textarea', 'nullable|string|max:300'],
            'phone' => ['Phone', 'text', 'required|string|max:30'],
        ]],
        'value' => ['About: why choose us', 'point', 'Title', 'content', 'The numbered points on the About page.', [
            'text' => ['Text', 'textarea', 'required|string|max:400'],
        ]],
        'milestone' => ['About: our journey', 'milestone', 'Year or label', 'content', 'The timeline on the About page.', [
            'text' => ['Text', 'textarea', 'required|string|max:400'],
        ]],
        'download' => ['Free resources', 'resource', 'Title', 'content', 'With a file the visitor downloads it. Without one the link opens the contact form.', [
            'group' => ['Group', 'text', 'required|string|max:60', 'For example Catalogue, Samples or For teachers.'],
            'meta' => ['Small line', 'text', 'nullable|string|max:120'],
            'file' => ['File (PDF, up to 20 MB)', 'pdf'],
            'teachers' => ['For teachers', 'toggle', null, 'Always goes through the specimen copy form, even with a file.'],
        ]],
        'zone' => ['Shipping zones', 'zone', 'Name', 'settings', 'A zone changes delivery for the states or PIN codes in it. Everywhere else uses the amounts in Settings. A PIN code match wins over a state.', [
            'states' => ['States', 'states'],
            'pincodes' => ['PIN codes', 'textarea', 'nullable|string|max:5000|regex:/^[\d\s,]*$/', 'Full PIN codes or just the first digits, separated by commas. 5000 covers 500001 to 500099.'],
            'fee' => ['Shipping fee (₹)', 'number', 'nullable|integer|min:0|max:100000', 'Empty: the fee in Settings.'],
            'free_from' => ['Free shipping from (₹)', 'number', 'nullable|integer|min:0|max:1000000', 'Empty: the amount in Settings.'],
            'per_kg' => ['Each extra kg (₹)', 'number', 'nullable|integer|min:0|max:100000', 'Empty: the amount in Settings.'],
            'no_cod' => ['No cash on delivery here', 'toggle'],
            'no_delivery' => ['We do not deliver here', 'toggle'],
        ]],
    ];

    protected $fillable = ['kind', 'slug', 'title', 'data', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['data' => 'array', 'is_active' => 'boolean'];
    }

    /** Visible entries of one kind as flat arrays, in the admin's order. Falls back to the config text before the table exists. */
    public static function list(string $kind): Collection
    {
        try {
            return static::where('kind', $kind)->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (self $row) => ['slug' => $row->slug, 'title' => $row->title, 'updated' => $row->updated_at?->toDateString()] + ($row->data ?? []));
        } catch (\Illuminate\Database\QueryException) {
            return collect(static::defaults()[$kind] ?? []);
        }
    }

    /** Articles whose day has come. */
    public static function posts(): Collection
    {
        return static::list('post')
            ->filter(fn ($post) => empty($post['date']) || $post['date'] <= now()->toDateString())
            ->map(fn ($post) => $post + ['tag' => '', 'image' => null, 'excerpt' => '', 'body' => ''])
            ->values();
    }

    /** Links of one menu. A link to a section hidden under Categories goes with it. */
    public static function menu(string $place): Collection
    {
        static $links = null;
        $links = app()->runningUnitTests() ? null : $links;
        $links ??= static::list('menu');

        return $links->where('place', $place)->reject(function ($link) {
            parse_str((string) parse_url($link['url'], PHP_URL_QUERY), $query);

            return isset($query['section']) && is_string($query['section']) && Category::isHidden('section', $query['section']);
        })->values();
    }

    public static function states(): array
    {
        return CheckoutController::STATES;
    }

    /** The text the website had before it could be edited (config/content.php and the old menus). */
    public static function defaults(): array
    {
        $text = fn (array $s) => isset($s['text_no_cod']) ? '{cod}'.$s['text'].'{/cod}{nocod}'.$s['text_no_cod'].'{/nocod}' : $s['text'];
        $section = fn (array $s) => "## {$s['heading']}\n\n".$text($s);

        return [
            'page' => collect(config('content.policies'))->map(fn ($p, $slug) => [
                'slug' => $slug, 'title' => $p['title'], 'policy' => true,
                'body' => collect($p['sections'])->map(fn ($s) => $s['heading'] === 'Cash on delivery' ? '{cod}'.$section($s).'{/cod}' : $section($s))->implode("\n\n"),
            ])->values()->all(),
            'post' => array_map(fn ($p) => ['body' => implode("\n\n", $p['body'])] + $p, config('content.posts')),
            'menu' => array_map(fn ($m) => ['title' => $m[0], 'place' => $m[1], 'url' => $m[2]], [
                ['Pre-primary', 'header', '/books?section=Pre-primary'],
                ['School books', 'header', '#books'],
                ['Smart Scores', 'header', '/books?section=CBSE%20High%20School'],
                ['Free resources', 'header', '/free-resources'],
                ['For teachers', 'header', '/specimen-copy'],
                ['Blog', 'header', '/blog'],
                ['Contact', 'header', '/contact'],
                ['About us', 'mobile', '/about'],
                ['Request a specimen copy', 'schools', '/specimen-copy'],
                ['Bulk order form', 'schools', '/bulk-order'],
                ['Request the catalogue', 'schools', '/free-resources'],
                ['Become a distributor', 'schools', '/become-a-distributor'],
                ['Regional order desks', 'schools', '/bookshops'],
                ['Write for us', 'schools', '/write-for-us'],
                ['About us', 'company', '/about'],
                ['News and media', 'company', '/blog'],
                ['Contact us', 'company', '/contact'],
                ['FAQ', 'company', '/faq'],
            ]),
            'faq' => array_map(fn ($f) => ['title' => $f['q'], 'answer' => $f['a']], config('content.faq')),
            'testimonial' => array_map(fn ($s) => ['title' => $s['name'], 'role' => $s['role'], 'quote' => $s['quote']], config('catalog.stories')),
            'desk' => array_map(fn ($s) => ['title' => $s['name']] + array_diff_key($s, ['name' => 1]), config('content.bookshops')),
            'value' => config('content.about.values'),
            'milestone' => array_map(fn ($m) => ['title' => $m['year'], 'text' => $m['text']], config('content.about.timeline')),
            'download' => config('content.resources'),
        ];
    }
}
