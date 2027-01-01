<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The Board Exam Sale on the CBSE pages: a real saving with one real end. */
class CbseSaleTest extends TestCase
{
    use RefreshDatabase;

    private const PAGE = '/cbse/books/smart-scores-maths-10';

    protected function setUp(): void
    {
        parent::setUp();
        Book::create(['slug' => 'smart-scores-maths-10', 'title' => 'Smart Scores', 'subject' => 'Mathematics', 'subject_filter' => 'Mathematics', 'series' => 'Smart Scores', 'class' => '10', 'section' => 'CBSE High School',
            'boards' => ['CBSE'], 'type' => 'Guides', 'image' => '/images/x.webp', 'mrp' => 1119, 'price' => 951, 'stock' => 10, 'is_active' => true]);
    }

    public function test_the_sale_shows_what_it_takes_off_and_ends_the_night_before_the_boards(): void
    {
        $this->travelTo('2027-02-15 18:00:00 UTC'); // 11:30 pm in India

        // 15 February 2027, 11:59:59 pm in India, the same for every visitor.
        $this->get(self::PAGE)->assertOk()
            ->assertSee('data-sale-ends="1802716199000"', false)
            ->assertSee('Board Exam Sale: 15% off')
            ->assertSee('15% off, ₹168 saved')
            ->assertSee('data-timer', false);
        $this->get('/cbse')->assertOk()->assertSee('Board Exam Sale live');
    }

    public function test_the_pages_drop_the_sale_once_it_is_over(): void
    {
        $this->travelTo('2027-02-15 18:30:01 UTC'); // just past midnight in India

        foreach ([self::PAGE, '/cbse', '/cbse/checkout/smart-scores-maths-10'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('Board Exam Sale')->assertDontSee('data-timer', false);
        }
    }

    public function test_a_book_at_full_price_claims_no_saving(): void
    {
        $this->travelTo('2027-01-05');
        Book::query()->update(['price' => 1119]);

        $this->get(self::PAGE)->assertOk()->assertDontSee('saved');
    }
}
