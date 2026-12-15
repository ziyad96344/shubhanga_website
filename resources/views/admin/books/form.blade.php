@extends('admin.layouts.app')

@php

    $editing = $book->exists;

@endphp
@section('title', $editing ? 'Edit book' : 'Add book')
@section('crumb', 'Books')
@section('heading'){!! $editing ? 'Edit <em>'.e($book->displayName()).'</em>' : 'Add a <em>book</em>' !!}@endsection
@section('actions')
    @if ($editing)
        <form method="post" action="{{ route('admin.books.duplicate', $book) }}">@csrf<button type="submit" class="btn btn--ghost btn--sm">Make a copy</button></form>
    @endif
    <a href="{{ route('admin.books.index') }}" class="btn btn--ghost btn--sm"><x-admin.icon name="arrow-left" size="14" /> All books</a>
@endsection

@php

    $dates = fn ($field) => old($field, $book->$field?->format('Y-m-d\TH:i'));

@endphp
@section('content')
    <form method="post" action="{{ $editing ? route('admin.books.update', $book) : route('admin.books.store') }}" enctype="multipart/form-data" class="grid grid-form">
        @csrf
        @if ($editing) @method('put') @endif

        <div class="grid">
            <section class="card card-pad form">
                <div class="card-head" style="margin: -26px -26px 4px; padding-inline: 26px;"><h2>Book <em>details</em></h2></div>
                <div class="form-row">
                    <div class="field">
                        <label for="title">Title</label>
                        <input id="title" name="title" value="{{ old('title', $book->title) }}" class="input" required placeholder="e.g. Mathematics or Smart Scores">
                        @error('title')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="subject">Second line</label>
                        <input id="subject" name="subject" value="{{ old('subject', $book->subject) }}" class="input" placeholder="e.g. Semester 1 or Science, Part 1">
                        <small>Shown after the title. Leave empty if not needed.</small>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="subject_filter">Subject</label>
                        <input id="subject_filter" name="subject_filter" value="{{ old('subject_filter', $book->subject_filter) }}" class="input" list="subjects" required>
                        <datalist id="subjects">@foreach ($options['subjects'] as $s)<option value="{{ $s }}">@endforeach</datalist>
                        <small>Used by the Subject filter on the website.</small>
                        @error('subject_filter')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="series">Series</label>
                        <input id="series" name="series" value="{{ old('series', $book->series) }}" class="input" list="series-list" required>
                        <datalist id="series-list">@foreach ($options['series'] as $s)<option value="{{ $s }}">@endforeach</datalist>
                    </div>
                </div>
                <div class="form-row" style="--cols: 3">
                    <div class="field">
                        <label for="section">Section</label>
                        <select id="section" name="section" class="select" required>
                            @foreach ($options['sections'] as $key => $label)
                                <option value="{{ $key }}" @selected(old('section', $book->section) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="class">Grade</label>
                        <select id="class" name="class" class="select" required>
                            @foreach ($options['classes'] as $class)
                                <option value="{{ $class }}" @selected(old('class', $book->class) === $class)>{{ ($options['classLabel'])($class) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="type">Book type</label>
                        <select id="type" name="type" class="select" required>
                            @foreach ($options['types'] as $type)
                                <option value="{{ $type }}" @selected(old('type', $book->type) === $type)>{{ \App\Support\Catalog::label('type', $type) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="field">
                    <span class="field-label">Boards this book is listed on</span>
                    <div class="checks">
                        @foreach ($options['boards'] as $board)
                            <label class="check"><input type="checkbox" name="boards[]" value="{{ $board }}" @checked(in_array($board, old('boards', $book->boards ?? []), true))> {{ \App\Support\Catalog::label('board', $board) }}</label>
                        @endforeach
                    </div>
                    @error('boards')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" class="textarea" placeholder="Leave empty to use the standard description for this kind of book.">{{ old('description', $book->description) }}</textarea>
                </div>
                <div class="form-row">
                    @foreach ([['isbn', 'ISBN', 'e.g. 978-81-000000-0-0'], ['author', 'Author', 'Optional'], ['edition', 'Edition', 'e.g. 2026 edition'], ['weight', 'Weight in grams', 'Used when delivery is charged by weight']] as [$name, $label, $hint])
                        <div class="field">
                            <label for="{{ $name }}">{{ $label }}</label>
                            <input id="{{ $name }}" name="{{ $name }}" @if ($name === 'weight') type="number" min="0" @endif value="{{ old($name, $book->$name) }}" class="input" placeholder="{{ $hint }}">
                            @error($name)<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="card card-pad form">
                <div class="card-head" style="margin: -26px -26px 4px; padding-inline: 26px;"><h2>Price and <em>stock</em></h2></div>
                <div class="form-row" style="--cols: 3">
                    <div class="field">
                        <label for="mrp">MRP (₹)</label>
                        <input id="mrp" type="number" min="0" name="mrp" value="{{ old('mrp', $book->mrp) }}" class="input" required>
                        @error('mrp')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="price">Selling price (₹)</label>
                        <input id="price" type="number" min="0" name="price" value="{{ old('price', $book->price) }}" class="input" required>
                        @error('price')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="stock">Copies in stock</label>
                        <input id="stock" type="number" min="0" name="stock" value="{{ old('stock', $book->stock) }}" class="input" required>
                        <small>{{ $book->bundle ? 'A combo uses the stock of the books in it, so this number is not used.' : 'At 0 the website shows “Out of stock”.' }}</small>
                    </div>
                </div>
                <div class="form-row" style="--cols: 3">
                    <div class="field">
                        <label for="sale_price">Sale price (₹)</label>
                        <input id="sale_price" type="number" min="1" name="sale_price" value="{{ old('sale_price', $book->sale_price) }}" class="input" placeholder="No sale">
                        <small>Replaces the selling price between the dates. Without dates it runs until you remove it.</small>
                        @error('sale_price')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="sale_starts_at">Sale starts</label>
                        <input id="sale_starts_at" type="datetime-local" name="sale_starts_at" value="{{ $dates('sale_starts_at') }}" class="input">
                    </div>
                    <div class="field">
                        <label for="sale_ends_at">Sale ends</label>
                        <input id="sale_ends_at" type="datetime-local" name="sale_ends_at" value="{{ $dates('sale_ends_at') }}" class="input">
                        @error('sale_ends_at')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="form-row" style="--cols: 3">
                    <div class="field">
                        <label for="badge">Badge</label>
                        <input id="badge" name="badge" value="{{ old('badge', $book->badge) }}" class="input" list="badges" placeholder="e.g. New, Best seller">
                        <datalist id="badges"><option value="New"><option value="Best seller"><option value="Bundle"></datalist>
                    </div>
                    <div class="field">
                        <label for="pages">Pages</label>
                        <input id="pages" type="number" min="1" name="pages" value="{{ old('pages', $book->pages) }}" class="input" placeholder="Leave empty for kits">
                        @error('pages')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="slug">Web address</label>
                        <input id="slug" name="slug" value="{{ old('slug', $book->slug) }}" class="input" placeholder="made from the title if left empty">
                        <small>If you change it, the old link moves to the new one.</small>
                        @error('slug')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </div>
            </section>

            <section class="card card-pad form" id="photos">
                <div class="card-head" style="margin: -26px -26px 4px; padding-inline: 26px;"><h2>More photos and <em>sample pages</em></h2></div>
                @if ($editing && $book->images->isNotEmpty())
                    <div style="display: flex; flex-wrap: wrap; gap: 14px;">
                        @foreach ($book->images as $photo)
                            <div style="width: 120px; display: grid; gap: 8px; justify-items: center;">
                                <img src="{{ $photo->path }}" alt="" style="width: 120px; height: 150px; object-fit: contain; background: var(--paper, #fff); border-radius: 10px;">
                                <input type="number" min="0" name="photo_order[{{ $photo->id }}]" value="{{ $photo->sort_order }}" class="input" style="height: auto; padding-block: 6px;" aria-label="Position of this photo">
                                <button type="submit" form="photo-{{ $photo->id }}" class="icon-btn icon-btn--danger" title="Remove photo"><x-admin.icon name="trash" size="14" /></button>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="form-row">
                    <div class="field">
                        <label for="photos-input">Add photos</label>
                        <input id="photos-input" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
                        <small>Back cover, inside pages. They show after the cover on the book's page.</small>
                        @error('photos.*')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="pdf">Sample pages (PDF)</label>
                        <input id="pdf" type="file" name="pdf" accept="application/pdf">
                        @if ($book->sample_pdf)
                            <label class="check"><input type="checkbox" name="remove_pdf" value="1"> <span>Remove the <a href="{{ $book->sample_pdf }}" target="_blank" class="link">saved PDF</a></span></label>
                        @else
                            <small>Up to 20 MB. Customers get a “Look inside” button.</small>
                        @endif
                        @error('pdf')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </div>
            </section>

            <section class="card card-pad form" id="links">
                <div class="card-head" style="margin: -26px -26px 4px; padding-inline: 26px;"><h2>Related books and <em>combo</em></h2></div>
                @php
                    $pick = fn (string $field) => \App\Models\Book::whereIn('id', old($field, $errors->any() ? [] : ($book->$field ?? [])))->get();
                @endphp
                <x-admin.book-picker name="related" :books="$pick('related')" label="Related books" help="Shown first under “You may also need”. Similar books fill the rest." />
                <x-admin.book-picker name="bundle" :books="$pick('bundle')" label="Books in this combo" help="Only for a set sold at one price. Selling the set takes one copy of each book from stock." />
            </section>

            <section class="card card-pad form" id="seo">
                <div class="card-head" style="margin: -26px -26px 4px; padding-inline: 26px;"><h2>Google and <em>sharing</em></h2></div>
                <p class="muted">Leave these empty to use the book's name and description.</p>
                <div class="field">
                    <label for="seo_title">SEO title</label>
                    <input id="seo_title" name="seo_title" value="{{ old('seo_title', $book->seo_title) }}" class="input" maxlength="160" data-count="60" placeholder="{{ $editing ? $book->displayName().', '.($options['classLabel'])($book->class).' | '.config('site.full_name') : 'Made from the book name' }}">
                    @error('seo_title')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="seo_description">SEO description</label>
                    <textarea id="seo_description" name="seo_description" class="textarea" style="min-height: 80px;" maxlength="320" data-count="155" placeholder="One or two sentences shown under the title on Google.">{{ old('seo_description', $book->seo_description) }}</textarea>
                    @error('seo_description')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="image_alt">Cover description (alt text)</label>
                        <input id="image_alt" name="image_alt" value="{{ old('image_alt', $book->image_alt) }}" class="input" maxlength="160" placeholder="For screen readers and Google Images">
                        @error('image_alt')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="share">Share image</label>
                        <input id="share" type="file" name="share" accept="image/jpeg,image/png,image/webp">
                        <small>Shown on WhatsApp and Facebook. 1200 × 630 works best. The cover is used without one.</small>
                        @if ($book->share_image)
                            <label class="check"><input type="checkbox" name="remove_share" value="1"> <span>Remove the <a href="{{ $book->share_image }}" target="_blank" class="link">saved image</a></span></label>
                        @endif
                        @error('share')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </div>
            </section>
        </div>

        <div class="sticky-side">
            <section class="card card-pad form">
                <span class="field-label">Cover</span>
                <div class="cover-drop">
                    <img id="cover-preview" src="{{ $book->image ?: asset('images/books/placeholder.webp') }}" alt="">
                    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-cover-input="#cover-preview">
                    <small class="muted">JPG, PNG or WebP, up to 5 MB. Saved as a 600px WebP.</small>
                </div>
                @error('cover')<span class="field-error">{{ $message }}</span>@enderror

                <div class="field">
                    <label for="sort_order">Position in the store</label>
                    <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $book->sort_order) }}" class="input" placeholder="Last">
                    <small>Smaller numbers come first.</small>
                </div>
                <label class="switch">
                    <span>Show on website<small>Hidden books stay here but not in the store.</small></span>
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $book->is_active))>
                </label>
                <label class="switch">
                    <span>New release<small>Appears in “New this session”.</small></span>
                    <input type="checkbox" name="is_new" value="1" @checked(old('is_new', $book->is_new))>
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn" style="flex: 1;"><x-admin.icon name="check" size="15" /> {{ $editing ? 'Save changes' : 'Add book' }}</button>
                </div>
                @if ($editing)
                    <a href="{{ route('books.show', $book->slug) }}" target="_blank" class="link" style="text-align: center;">View on website ↗</a>
                    <p class="muted" style="text-align: center;">{{ $book->sold_count }} sold · updated {{ $book->updated_at?->diffForHumans() }}</p>
                @endif
            </section>
        </div>
    </form>

    @if ($editing)
        @foreach ($book->images as $photo)
            <form method="post" action="{{ route('admin.books.photos.destroy', [$book, $photo->id]) }}" id="photo-{{ $photo->id }}" data-confirm="Remove this photo?" hidden>@csrf @method('delete')</form>
        @endforeach
        @php
            $moves = $book->stockMovements()->latest('id')->take(30)->get();
        @endphp
        <section class="card" id="stock-history">
            <div class="card-head"><h2>Stock <em>history</em></h2><span class="muted">Last 30 changes</span></div>
            @if ($moves->isEmpty())
                <div class="empty">No changes recorded yet.</div>
            @else
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>When</th><th>Why</th><th>By</th><th class="num">Change</th><th class="num">Left</th></tr></thead>
                    <tbody>
                        @foreach ($moves as $move)
                            <tr><td>{{ $move->created_at->format('d M Y, g:i a') }}</td><td>{{ $move->reason }}</td><td class="muted">{{ $move->user?->name ?? 'Website' }}</td><td class="num strong">{{ $move->change > 0 ? '+' : '' }}{{ $move->change }}</td><td class="num">{{ $move->balance }}</td></tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif
        </section>
    @endif
@endsection
