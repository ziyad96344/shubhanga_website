<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The ad pages carry the Meta and Google tags, and their footer links open. */
class CbseTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Book::create(['slug' => 'smart-scores-maths-10', 'title' => 'Smart Scores', 'subject' => 'Mathematics', 'subject_filter' => 'Mathematics', 'series' => 'Smart Scores', 'class' => '10', 'section' => 'CBSE High School',
            'boards' => ['CBSE'], 'type' => 'Guides', 'image' => '/images/x.webp', 'mrp' => 1119, 'price' => 951, 'stock' => 10, 'is_active' => true]);
    }

    /** Every page an ad click can reach before the order. */
    private const PAGES = ['/cbse', '/cbse/books/smart-scores-maths-10', '/cbse/checkout/smart-scores-maths-10', '/cbse/track'];

    public function test_the_ad_pages_load_the_store_pixel(): void
    {
        foreach (self::PAGES as $page) {
            $this->get($page)->assertOk()->assertSee("fbq('init', \"2093032668081421\")", false);
        }
    }

    public function test_a_book_page_keeps_its_price_and_buy_button_in_reach_while_in_stock(): void
    {
        $page = '/cbse/books/smart-scores-maths-10';
        $this->get($page)->assertOk()->assertSee('data-buy-bar', false);

        Book::query()->update(['stock' => 0]);
        \App\Support\Catalog::flush();
        $this->get($page)->assertOk()->assertDontSee('data-buy-bar', false);
    }

    public function test_the_ad_pages_load_the_tags_once_their_ids_are_set(): void
    {
        config(['site.tracking.pixel' => null]);
        foreach (self::PAGES as $page) {
            $this->get($page)->assertOk()->assertDontSee('fbevents.js', false);
        }

        config(['site.tracking.pixel' => '1234567890', 'site.tracking.ga' => 'G-TEST123']);
        foreach (self::PAGES as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, "fbq('init', \"1234567890\")"), $page);
            $this->assertSame(1, substr_count($html, "fbq('track', 'PageView')"), $page);
            $this->assertStringContainsString('gtag/js?id=G-TEST123', $html, $page);
        }
    }

    public function test_staff_visits_are_not_counted(): void
    {
        config(['site.tracking.pixel' => '1234567890']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (self::PAGES as $page) {
            $this->get($page)->assertOk()->assertDontSee('fbevents.js', false);
        }
    }

    public function test_the_footer_policy_links_open(): void
    {
        $html = $this->get('/cbse')->assertOk()->getContent();
        foreach (['shipping', 'returns'] as $slug) {
            $this->assertStringContainsString(route('policy', $slug), $html);
            $this->get(route('policy', $slug))->assertOk();
        }
    }
}
