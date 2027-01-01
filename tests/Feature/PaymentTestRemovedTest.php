<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The Rs 2 payment test item cannot be seen or bought, even where its row is still in the database. */
class PaymentTestRemovedTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_no_longer_be_seen_or_bought(): void
    {
        $slug = 'payment-test-7k2m9q';
        $book = ['title' => 'Smart Scores', 'subject' => 'Mathematics', 'subject_filter' => 'Mathematics', 'series' => 'Smart Scores', 'class' => '10', 'section' => 'CBSE High School',
            'boards' => ['CBSE'], 'type' => 'Guides', 'image' => '/images/x.webp', 'mrp' => 1119, 'price' => 951, 'stock' => 10, 'is_active' => true];
        Book::create(['slug' => 'smart-scores-maths-10'] + $book);
        Book::create(['slug' => $slug, 'mrp' => 2, 'price' => 2] + $book);

        foreach (['/cbse/checkout/'.$slug, '/cbse/books/'.$slug, '/books/'.$slug] as $page) {
            $this->get($page)->assertNotFound();
        }
        foreach (['/cbse', '/books', '/sitemap.xml'] as $page) {
            $this->get($page)->assertOk()->assertDontSee($slug, false);
        }
        $this->postJson('/cbse/quote', ['items' => [$slug => 1]])->assertUnprocessable();

        (require database_path('migrations/2027_01_02_000000_remove_payment_test_book.php'))->up();
        $this->assertSame(['smart-scores-maths-10'], Book::pluck('slug')->all());
    }
}
