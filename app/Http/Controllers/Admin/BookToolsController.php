<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Support\BookSheet;
use App\Support\Csv;
use App\Support\Files;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Many books at once: bulk changes, quick edit, the CSV sheet, plus duplicate. */
class BookToolsController extends Controller
{
    private const ACTIONS = ['show', 'hide', 'stock', 'percent', 'sale', 'sale_off'];

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
            'action' => ['required', Rule::in(self::ACTIONS)],
            'amount' => ['nullable', 'required_if:action,stock,percent,sale', 'integer', 'min:-90', 'max:1000000'],
            'until' => ['nullable', 'date'],
        ], ['ids.required' => 'Tick at least one book.', 'amount.required_if' => 'Type the number for this change.']);

        $amount = (int) ($data['amount'] ?? 0);
        if (($data['action'] === 'stock' && $amount < 0) || ($data['action'] === 'sale' && ($amount < 1 || $amount > 90)) || ($data['action'] === 'percent' && $amount > 300)) {
            return back()->with('error', 'That number does not fit this change. Stock starts at 0, and a sale is 1 to 90 percent off.');
        }

        $books = Book::whereIn('id', $data['ids'])->get();
        DB::transaction(fn () => Stock::because('Bulk change', fn () => $books->each(function (Book $book) use ($data, $amount) {
            $book->update(match ($data['action']) {
                'show' => ['is_active' => true],
                'hide' => ['is_active' => false],
                'stock' => $book->bundle ? [] : ['stock' => $amount],
                // The selling price never goes over the MRP printed on the book.
                'percent' => ['price' => min($book->mrp, max(0, (int) round($book->price * (100 + $amount) / 100)))],
                'sale' => ['sale_price' => max(1, (int) round($book->price * (100 - $amount) / 100)), 'sale_starts_at' => null, 'sale_ends_at' => isset($data['until']) ? \Carbon\Carbon::parse($data['until'])->endOfDay() : null],
                'sale_off' => ['sale_price' => null, 'sale_starts_at' => null, 'sale_ends_at' => null],
            });
        })));

        return back()->with('success', $books->count().' '.str('book')->plural($books->count()).' changed.');
    }

    /** Prices, stock and order typed straight into the list. */
    public function quickSave(Request $request)
    {
        $data = $request->validate([
            'books' => ['required', 'array', 'max:200'],
            'books.*.mrp' => ['required', 'integer', 'min:0', 'max:100000'],
            'books.*.price' => ['required', 'integer', 'min:0', 'max:100000', 'lte:books.*.mrp'],
            'books.*.stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'books.*.sort_order' => ['required', 'integer', 'min:0', 'max:1000000'],
        ], ['books.*.price.lte' => 'A price cannot be more than its MRP.', 'required' => 'A number is missing.']);

        $changed = DB::transaction(function () use ($data) {
            $changed = 0;
            foreach (Book::whereIn('id', array_keys($data['books']))->get() as $book) {
                $row = array_map('intval', array_filter($data['books'][$book->id], fn ($v) => $v !== null));
                $book->fill($book->bundle ? array_diff_key($row, ['stock' => 1]) : $row);
                $changed += $book->isDirty() ? 1 : 0;
                $book->save();
            }

            return $changed;
        });

        return back()->with('success', $changed.' '.str('book')->plural($changed).' updated.');
    }

    public function duplicate(Book $book)
    {
        $copy = $book->replicate(['slug', 'sold_count', 'rating', 'reviews', 'share_image', 'sample_pdf']);
        $copy->fill(['title' => $book->title.' (copy)', 'slug' => BookController::freeSlug($book->slug.'-copy'), 'stock' => 0, 'is_active' => false, 'sort_order' => (int) Book::max('sort_order') + 1]);
        $copy->save();

        return redirect()->route('admin.books.edit', $copy)->with('success', 'Copy made. It stays hidden until you switch it on.');
    }

    public function export()
    {
        return Csv::download('books', BookSheet::COLUMNS, (function () {
            foreach (Book::orderBy('sort_order')->orderBy('id')->lazy() as $book) {
                yield BookSheet::row($book);
            }
        })());
    }

    public function importForm()
    {
        return view('admin.books.import');
    }

    public function import(Request $request)
    {
        $request->validate(['sheet' => ['required', 'file', 'mimes:csv,txt', 'max:10240']], ['sheet.*' => 'Choose a CSV file of up to 10 MB.']);

        [$stats, $errors] = BookSheet::import($request->file('sheet')->getRealPath());
        if ($errors) {
            return back()->with('sheet_errors', $errors)->with('error', 'Nothing was changed. Correct these rows and upload the sheet again.');
        }
        Category::addMissingSubjects();

        return redirect()->route('admin.books.index')->with('success', "Sheet loaded: {$stats['created']} added, {$stats['updated']} updated.");
    }

    public function removeImage(Book $book, int $image)
    {
        $photo = $book->images()->findOrFail($image);
        Files::remove($photo->path);
        $photo->delete();

        return back()->with('success', 'Photo removed.');
    }
}
