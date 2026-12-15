<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Support\Catalog;
use App\Support\Files;
use App\Support\Images;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    public function index(Request $request)
    {
        // Remember the list page and filters so saving a book comes back here.
        $request->session()->put('admin.books.list', $request->fullUrl());
        $query = Book::query();

        if ($request->filled('search')) {
            $term = '%'.$request->search.'%';
            $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('subject', 'like', $term)
                ->orWhere('subject_filter', 'like', $term)->orWhere('slug', 'like', $term)->orWhere('series', 'like', $term)->orWhere('isbn', 'like', $term)->orWhere('author', 'like', $term));
        }
        if ($request->filled('board')) {
            $query->where('boards', 'like', '%"'.$request->board.'"%');
        }
        foreach (['section', 'class'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }
        match ($request->input('status')) {
            'active' => $query->where('is_active', true),
            'hidden' => $query->where('is_active', false),
            'low' => $query->lowStock(),
            'sale' => $query->whereNotNull('sale_price'),
            'combo' => $query->whereNotNull('bundle'),
            'no_cover' => $query->where('cover_pending', true),
            default => null,
        };

        return view('admin.books.index', [
            'books' => $query->orderByDesc('is_active')->orderBy('sort_order')->orderBy('id')->paginate(25)->withQueryString(),
            'options' => $this->options(),
        ]);
    }

    public function create()
    {
        return view('admin.books.form', ['book' => new Book(['series' => 'Shubhanga', 'type' => 'Textbooks', 'stock' => 0, 'is_active' => true, 'boards' => []]), 'options' => $this->options()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['sort_order'] ??= (int) Book::max('sort_order') + 1;
        $book = Book::create($data);
        $this->saveCover($request, $book);
        $this->saveFiles($request, $book);
        $this->saveShareImage($request, $book);
        Category::addMissingSubjects();

        return redirect()->to($this->listUrl())->with('success', 'Book “'.$book->displayName().'” added.');
    }

    public function edit(Book $book)
    {
        return view('admin.books.form', ['book' => $book, 'options' => $this->options()]);
    }

    public function update(Request $request, Book $book)
    {
        $data = $this->validated($request, $book);
        $data['sort_order'] ??= $book->sort_order;
        $book->update($data);
        $this->saveCover($request, $book);
        $this->saveFiles($request, $book);
        $this->saveShareImage($request, $book);
        Category::addMissingSubjects();

        return redirect()->to($this->listUrl())->with('success', 'Book “'.$book->displayName().'” updated.');
    }

    public function destroy(Book $book)
    {
        $book->images->each(fn ($image) => Files::remove($image->path));
        Files::remove($book->sample_pdf);
        $book->delete();

        return back()->with('success', 'Book deleted.');
    }

    /** Quick show / hide from the list. */
    public function toggle(Book $book)
    {
        $book->update(['is_active' => ! $book->is_active]);

        return back()->with('success', $book->displayName().' is now '.($book->is_active ? 'visible' : 'hidden').' on the site.');
    }

    /** Rules for one book; the CSV sheet uses them too. */
    public static function rules(?Book $book = null): array
    {
        $o = (new self)->options();

        return [
            'title' => ['required', 'string', 'max:120'],
            'subject' => ['nullable', 'string', 'max:120'],
            'subject_filter' => ['required', 'string', 'max:80'],
            'series' => ['required', 'string', 'max:80'],
            'class' => ['required', Rule::in($o['classes'])],
            'section' => ['required', Rule::in(array_keys($o['sections']))],
            'boards' => ['required', 'array', 'min:1'],
            'boards.*' => [Rule::in($o['boards'])],
            'type' => ['required', Rule::in($o['types'])],
            'slug' => ['nullable', 'alpha_dash', 'max:150', Rule::unique('books', 'slug')->ignore($book?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'mrp' => ['required', 'integer', 'min:0', 'max:100000'],
            'price' => ['required', 'integer', 'min:0', 'max:100000', 'lte:mrp'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'badge' => ['nullable', 'string', 'max:30'],
            'pages' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'image_alt' => ['nullable', 'string', 'max:160'],
            'isbn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9Xx -]+$/'],
            'author' => ['nullable', 'string', 'max:160'],
            'edition' => ['nullable', 'string', 'max:60'],
            'weight' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'sale_price' => ['nullable', 'integer', 'min:1', 'max:100000', 'lt:price'],
            'sale_starts_at' => ['nullable', 'date'],
            'sale_ends_at' => ['nullable', 'date', 'after:sale_starts_at'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    private function validated(Request $request, ?Book $book = null): array
    {
        $data = $request->validate(self::rules($book) + [
            'related' => ['nullable', 'array', 'max:12'],
            'related.*' => ['integer', 'exists:books,id'],
            'bundle' => ['nullable', 'array', 'max:40'],
            'bundle.*' => ['integer', 'exists:books,id'],
            'share' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ], ['price.lte' => 'Price cannot be more than the MRP.', 'boards.required' => 'Pick at least one board.', 'sale_price.lt' => 'The sale price must be lower than the selling price.', 'sale_ends_at.after' => 'The sale must end after it starts.', 'isbn.regex' => 'An ISBN has only numbers and dashes.', 'photos.*.max' => 'Each photo can be up to 5 MB.', 'pdf.max' => 'The PDF can be up to 20 MB.', 'pdf.mimes' => 'Upload a PDF file.']);

        // A combo holds single books only: never itself or another combo.
        $data['related'] = array_map('intval', array_diff($data['related'] ?? [], [$book?->id])) ?: null;
        $bundle = Book::whereIn('id', array_diff($data['bundle'] ?? [], [$book?->id]))->whereNull('bundle')->pluck('id')->all();
        $data['bundle'] = $bundle ?: null;
        if (isset($data['sale_ends_at']) && strlen($data['sale_ends_at']) === 10) {
            $data['sale_ends_at'] .= ' 23:59:59';
        }

        // An empty web address keeps the one the book has; a new book gets one from its title.
        $data['slug'] = ($data['slug'] ?? null) ?: ($book?->slug ?? self::freeSlug(Str::slug(trim($data['title'].' '.($data['subject'] ?? '').' class '.$data['class']))));
        $data['is_new'] = $request->boolean('is_new');
        $data['is_active'] = $request->boolean('is_active');
        unset($data['cover'], $data['share'], $data['photos'], $data['pdf']);

        return $data;
    }

    public static function freeSlug(string $base): string
    {
        $slug = $base;
        for ($i = 2; Book::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** Extra photos, their order, and the sample PDF. */
    private function saveFiles(Request $request, Book $book): void
    {
        foreach ((array) $request->input('photo_order', []) as $id => $order) {
            $book->images()->whereKey((int) $id)->update(['sort_order' => max(0, (int) $order)]);
        }
        $last = (int) $book->images()->max('sort_order');
        foreach ($request->file('photos', []) as $photo) {
            if ($path = Images::save($photo, '/images/gallery/'.$book->id.'-'.Str::lower(Str::random(10)).'.webp', 1200)) {
                $book->images()->create(['path' => $path, 'sort_order' => ++$last]);
            }
        }
        if ($request->hasFile('pdf') || $request->boolean('remove_pdf')) {
            Files::remove($book->sample_pdf);
            $book->update(['sample_pdf' => $request->hasFile('pdf') ? Files::savePdf($request->file('pdf'), $book->slug.'-sample') : null]);
        }
    }

    /** Image used when the page is shared; without one the cover is used. */
    private function saveShareImage(Request $request, Book $book): void
    {
        if ($request->hasFile('share')) {
            $path = Images::save($request->file('share'), '/images/books/share/'.$book->id.'.webp', 1200);
            if ($path) {
                $book->update(['share_image' => $path.'?v='.time()]);
            }
        } elseif ($request->boolean('remove_share')) {
            $book->update(['share_image' => null]);
        }
    }

    /** Saves an uploaded cover as public/images/books/{slug}.webp (600px wide). */
    private function saveCover(Request $request, Book $book): void
    {
        if (! $request->hasFile('cover')) {
            return;
        }

        $path = Images::save($request->file('cover'), '/images/books/'.$book->slug.'.webp', 600);
        if (! $path) {
            return;
        }

        $book->update(['image' => $path.'?v='.time(), 'cover_pending' => false]);
    }

    private function listUrl(): string
    {
        return session('admin.books.list', route('admin.books.index'));
    }

    private function names(string $kind, array $default): array
    {
        return array_map('strval', array_keys(config('catalog.categories')[$kind] ?? [])) ?: $default;
    }

    private function options(): array
    {
        return [
            // Hidden categories stay available here, so books in them can still be edited.
            'boards' => $this->names('board', config('catalog.boards')),
            'sections' => collect($this->names('section', array_keys(config('catalog.sections'))))->mapWithKeys(fn ($s) => [$s => Catalog::sectionLabel($s)])->all(),
            'classes' => $this->names('class', config('catalog.classes')),
            'types' => $this->names('type', config('catalog.book_types')),
            'subjects' => Book::query()->distinct()->orderBy('subject_filter')->pluck('subject_filter')->all(),
            'series' => Book::query()->distinct()->orderBy('series')->pluck('series')->all(),
            'classLabel' => fn ($c) => Catalog::classLabel($c),
        ];
    }
}
