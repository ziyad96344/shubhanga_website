<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Support\Catalog;
use App\Support\PriceListImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceListImportTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Catalog::flush();
        parent::tearDown();
    }

    private function row(array $overrides): array
    {
        return $overrides + ['sn' => '1', 'class' => 'Grade - 3', 'series' => 'Primestep', 'title' => 'Math Textbook', 'pages' => '216', 'price' => '729', 'price_plus_10' => '802', 'discounted_7' => '746'];
    }

    public function test_the_saved_sheet_has_every_row_with_unique_slugs(): void
    {
        $rows = PriceListImport::read(base_path('database/data/price-list.csv'));
        $slugs = array_map(fn ($r) => PriceListImport::slugFor(PriceListImport::map($r)), $rows);

        $this->assertCount(396, $rows);
        $this->assertSame(count($slugs), count(array_unique($slugs)));
    }

    public function test_row_mapping(): void
    {
        $book = PriceListImport::map($this->row([]));
        $this->assertSame(['Primestep', 'Maths Textbook', '3', 'Primary', 'Mathematics', 'Textbooks', 216, 802, 746],
            [$book['title'], $book['subject'], $book['class'], $book['section'], $book['subject_filter'], $book['type'], $book['pages'], $book['mrp'], $book['price']]);

        $kit = PriceListImport::map($this->row(['class' => 'Lower KG', 'series' => 'KinderQuest', 'title' => 'All-in-One Kit', 'pages' => '']));
        $this->assertSame(['PP1', 'Pre-primary', 'Pre-primary', null], [$kit['class'], $kit['section'], $kit['type'], $kit['pages']]);

        $smart = PriceListImport::map($this->row(['class' => 'Grade - 10', 'series' => 'Smart Scores', 'title' => 'Hindi - SL']));
        $this->assertSame(['CBSE'], $smart['boards']);
        $this->assertSame('CBSE High School', $smart['section']);
        $this->assertSame('Hindi, Second Language', $smart['subject']);

        $telugu = PriceListImport::map($this->row(['class' => 'Grade - 8', 'series' => 'Excelpath', 'title' => 'Telugu - FL']));
        $this->assertSame(['Andhra Pradesh', 'Telangana'], $telugu['boards']);
        $this->assertSame('State Board High School', $telugu['section']);

        $skill = PriceListImport::map($this->row(['series' => 'Additional Book', 'title' => 'Vedic Math']));
        $this->assertSame(['Shubhanga', 'Vedic Maths', null, 'Skill books'], [$skill['series'], $skill['title'], $skill['subject'], $skill['type']]);

        $map = PriceListImport::map($this->row(['class' => 'Grade - 9', 'series' => 'Additional Book', 'title' => 'Social - Skill / Map Book - TG']));
        $this->assertSame(['Telangana'], $map['boards']);
        $this->assertSame('Social Skill and Map Book (Telangana)', $map['title']);
    }

    public function test_import_keeps_existing_covers_and_hides_books_not_in_the_sheet(): void
    {
        $base = ['subject_filter' => 'x', 'section' => 'Primary', 'boards' => ['CBSE'], 'mrp' => 100, 'price' => 90];
        Book::create([...$base, ...['slug' => 'abacus-class-1', 'title' => 'Abacus', 'class' => '1', 'image' => '/images/books/abacus-class-1.webp', 'stock' => 7]]);
        Book::create([...$base, ...['slug' => 'smart-scores-english-class-6-cbse', 'title' => 'Smart Scores', 'subject' => 'English', 'subject_filter' => 'English', 'series' => 'Smart Scores', 'class' => '6', 'image' => '/images/books/ss.webp']]);
        $old = Book::create([...$base, ...['slug' => 'rhymewing-rhymes-nursery', 'title' => 'Rhymewing', 'class' => 'Nursery']]);

        $stats = PriceListImport::run(base_path('database/data/price-list.csv'));

        $this->assertSame(396, Book::where('is_active', true)->count());
        $this->assertSame(1, $stats['hidden']);
        $this->assertFalse($old->fresh()->is_active);

        $abacus = Book::where('slug', 'abacus-class-1')->first();
        $this->assertSame('/images/books/abacus-class-1.webp', $abacus->image);
        $this->assertFalse($abacus->cover_pending);
        $this->assertSame(7, $abacus->stock);
        $this->assertSame(244, $abacus->price);

        $smart = Book::where('slug', 'smart-scores-english-class-6-cbse')->first();
        $this->assertSame(572, $smart->price);
        $this->assertSame(296, $smart->pages);

        // Covers shipped in public/images/books are picked up on a fresh database.
        $trinova = Book::where('slug', 'trinova-iit-jee-neet-foundation-kit-class-9')->first();
        $this->assertFalse($trinova->cover_pending);
        $this->assertSame('/images/books/sheet/396.webp', $trinova->image);

        // Running it again changes nothing.
        $again = PriceListImport::run(base_path('database/data/price-list.csv'));
        $this->assertSame([0, 396], [$again['created'], $again['updated']]);
    }

    public function test_books_without_a_cover_get_a_typeset_cover(): void
    {
        PriceListImport::run(base_path('database/data/price-list.csv'));
        Book::where('slug', 'primestep-maths-textbook-class-3')->update(['image' => null, 'cover_pending' => true]);
        Catalog::flush();

        $this->get('/books/primestep-maths-textbook-class-3')
            ->assertOk()
            ->assertSee('Maths Textbook')
            ->assertSee('216')
            ->assertSee('role="img"', false);
    }
}
