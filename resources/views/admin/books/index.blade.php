@extends('admin.layouts.app')

@section('title', 'Books')
@section('crumb', 'Catalogue')
@section('heading')All <em>books</em>@endsection
@section('actions')
    <a href="{{ route('admin.books.import') }}" class="btn btn--ghost btn--sm">CSV sheet</a>
    <a href="{{ request()->fullUrlWithQuery(['quick' => request('quick') ? null : 1]) }}" class="btn btn--ghost btn--sm">{{ request('quick') ? 'Done editing' : 'Quick edit' }}</a>
    <a href="{{ route('admin.books.create') }}" class="btn btn--sm"><x-admin.icon name="plus" size="14" /> Add book</a>
@endsection

@section('content')
    @php($quick = request()->boolean('quick') && $books->isNotEmpty())
    @if ($quick)<form method="post" action="{{ route('admin.books.quick') }}" id="quick">@csrf</form>@endif
    <form method="get" class="card card-pad toolbar">
        @if (request('quick'))<input type="hidden" name="quick" value="1">@endif
        <div class="filters">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search title, subject, author or ISBN" class="input">
            <select name="board" class="select" data-autosubmit>
                <option value="">All boards</option>
                @foreach ($options['boards'] as $board)
                    <option value="{{ $board }}" @selected(request('board') === $board)>{{ \App\Support\Catalog::label('board', $board) }}</option>
                @endforeach
            </select>
            <select name="section" class="select" data-autosubmit>
                <option value="">All sections</option>
                @foreach ($options['sections'] as $key => $label)
                    <option value="{{ $key }}" @selected(request('section') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="class" class="select" data-autosubmit>
                <option value="">All grades</option>
                @foreach ($options['classes'] as $class)
                    <option value="{{ $class }}" @selected(request('class') === $class)>{{ ($options['classLabel'])($class) }}</option>
                @endforeach
            </select>
            <select name="status" class="select" data-autosubmit>
                <option value="">Any status</option>
                <option value="active" @selected(request('status') === 'active')>Visible</option>
                <option value="hidden" @selected(request('status') === 'hidden')>Hidden</option>
                <option value="low" @selected(request('status') === 'low')>Low stock ({{ config('site.low_stock_at') }} or less)</option>
                <option value="sale" @selected(request('status') === 'sale')>Sale price set</option>
                <option value="combo" @selected(request('status') === 'combo')>Combos</option>
                <option value="no_cover" @selected(request('status') === 'no_cover')>Cover coming soon</option>
            </select>
            <button type="submit" class="btn btn--ghost btn--sm"><x-admin.icon name="search" size="14" /> Filter</button>
            @if (request()->hasAny(['search', 'board', 'section', 'class', 'status']))
                <a href="{{ route('admin.books.index') }}" class="link">Clear</a>
            @endif
        </div>
    </form>

    @if ($quick)
        <div class="card card-pad toolbar">
            <p class="muted">Change MRP, price, stock and position in the rows, then save this page of the list.</p>
            <button type="submit" form="quick" class="btn btn--sm"><x-admin.icon name="check" size="14" /> Save all rows</button>
        </div>
    @elseif ($books->isNotEmpty())
        <form method="post" action="{{ route('admin.books.bulk') }}" id="bulk" class="card card-pad toolbar" data-bulk="books">
            @csrf
            <div class="filters">
                <label class="check"><input type="checkbox" data-check-all="bulk"> All on this page</label>
                <select name="action" class="select" aria-label="Change for the ticked books" required>
                    <option value="">With ticked books…</option>
                    <option value="show">Show on website</option>
                    <option value="hide">Hide from website</option>
                    <option value="stock">Set stock to</option>
                    <option value="percent">Change price by %</option>
                    <option value="sale">Start a sale, % off</option>
                    <option value="sale_off">End the sale</option>
                </select>
                <input type="number" name="amount" class="input" style="width: 130px;" placeholder="Number" aria-label="Number for the change" hidden>
                <input type="date" name="until" class="input" aria-label="Last day of the sale" title="Last day of the sale. Empty: until you end it." hidden>
                <button type="submit" class="btn btn--sm">Apply</button>
                <span class="muted" data-bulk-count></span>
            </div>
            @foreach (['ids', 'amount'] as $name)@error($name)<span class="field-error">{{ $message }}</span>@enderror @endforeach
        </form>
    @endif

    <section class="card">
        @if ($books->isEmpty())
            <div class="empty"><h3>No books found</h3><p>Try another filter, or add a new book.</p></div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        @if ($quick)<tr><th>Book</th><th>Grade</th><th>MRP (₹)</th><th>Price (₹)</th><th>Stock</th><th>Position</th></tr>@else<tr><th></th><th>Book</th><th>Grade</th><th>Section and boards</th><th class="num">Price</th><th class="num">Stock</th><th>Status</th><th></th></tr>@endif
                    </thead>
                    <tbody>
                        @foreach ($books as $book)
                            <tr>
                                @unless ($quick)<td style="width: 34px;"><input type="checkbox" form="bulk" name="ids[]" value="{{ $book->id }}" data-check aria-label="Select {{ $book->displayName() }}"></td>@endunless
                                <td>
                                    <a href="{{ route('admin.books.edit', $book) }}" class="cell-book">
                                        <img src="{{ $book->image }}" alt="" loading="lazy">
                                        <span>
                                            <strong>{{ $book->displayName() }}</strong>
                                            <span class="muted">{{ $book->series }} · {{ $book->subject_filter }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td>{{ ($options['classLabel'])($book->class) }}</td>
                                @if ($quick)
                                    @foreach (['mrp' => 'MRP', 'price' => 'Price', 'stock' => 'Stock', 'sort_order' => 'Position'] as $field => $label)
                                        <td>
                                            <input type="number" min="0" form="quick" name="books[{{ $book->id }}][{{ $field }}]" value="{{ old("books.{$book->id}.{$field}", $book->$field) }}" class="input" style="width: 100px; height: auto; padding-block: 8px;" aria-label="{{ $label }} of {{ $book->displayName() }}" @disabled($field === 'stock' && $book->bundle)>
                                            @error("books.{$book->id}.{$field}")<span class="field-error">{{ $message }}</span>@enderror
                                        </td>
                                    @endforeach
                                    </tr>
                                    @continue
                                @endif
                                <td style="max-width: 260px;">
                                    <div class="strong" style="font-size: .84rem;">{{ $options['sections'][$book->section] ?? $book->section }}</div>
                                    @if (count($book->boards) >= 6)
                                        <span class="chip">{{ count($book->boards) }} boards</span>
                                    @else
                                        @foreach ($book->boards as $board)<span class="chip">{{ \App\Support\Catalog::label('board', $board) }}</span>@endforeach
                                    @endif
                                </td>
                                <td class="num"><strong>₹{{ number_format($book->currentPrice()) }}</strong>@if ($book->onSale())<div><span class="badge badge--brand">Sale</span></div>@endif @if ($book->mrp > $book->currentPrice())<div class="muted"><s>₹{{ number_format($book->mrp) }}</s></div>@endif</td>
                                @php($left = $book->available())
                                <td class="num"><span class="badge {{ $left <= 0 ? 'badge--brand' : ($left <= config('site.low_stock_at') ? 'badge--warn' : 'badge--ok') }}">{{ $left }}</span>@if ($book->bundle)<div class="muted">Combo</div>@endif</td>
                                <td>
                                    @if ($book->is_active)<span class="badge badge--ok">Visible</span>@else<span class="badge badge--muted">Hidden</span>@endif
                                    @if ($book->cover_pending)<div class="muted" style="margin-top: 4px;">Cover coming soon</div>@endif
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <a href="{{ route('books.show', $book->slug) }}" target="_blank" class="icon-btn" title="View on website"><x-admin.icon name="external" size="15" /></a>
                                        <form method="post" action="{{ route('admin.books.toggle', $book) }}">
                                            @csrf @method('patch')
                                            <button type="submit" class="icon-btn" title="{{ $book->is_active ? 'Hide from website' : 'Show on website' }}"><x-admin.icon :name="$book->is_active ? 'eye-off' : 'eye'" size="15" /></button>
                                        </form>
                                        <a href="{{ route('admin.books.edit', $book) }}" class="icon-btn" title="Edit"><x-admin.icon name="edit" size="15" /></a>
                                        <form method="post" action="{{ route('admin.books.destroy', $book) }}" data-confirm="Delete “{{ $book->displayName() }}”? This cannot be undone.">
                                            @csrf @method('delete')
                                            <button type="submit" class="icon-btn icon-btn--danger" title="Delete"><x-admin.icon name="trash" size="15" /></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @include('admin.partials.pager', ['paginator' => $books])
    </section>
@endsection
