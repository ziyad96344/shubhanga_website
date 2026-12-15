@extends('admin.layouts.app')

@section('title', 'Books sheet')
@section('crumb', 'Books')
@section('heading')Books by <em>CSV sheet</em>@endsection
@section('actions')
    <a href="{{ route('admin.books.index') }}" class="btn btn--ghost btn--sm"><x-admin.icon name="arrow-left" size="14" /> All books</a>
@endsection

@section('content')
    @if (session('sheet_errors'))
        <section class="card card-pad">
            <ul class="mini-list">@foreach (session('sheet_errors') as $line)<li>{{ $line }}</li>@endforeach</ul>
        </section>
    @endif
    <section class="card card-pad form" style="max-width: 760px;">
        <p><strong>1.</strong> Download the sheet. It opens in Excel and Google Sheets with every book, price and stock count.</p>
        <p><a href="{{ route('admin.books.export') }}" class="btn btn--ghost btn--sm">Download all books (CSV)</a></p>
        <p><strong>2.</strong> Change what you need and save it as CSV.</p>
        <ul class="muted" style="margin: 0; padding-left: 20px; display: grid; gap: 6px;">
            <li>Books are matched by the <code>slug</code> column. Do not change it.</li>
            <li>An empty cell leaves that value as it is. You can delete columns you do not need.</li>
            <li>A row with no slug adds a book. It stays hidden unless <code>is_active</code> is yes.</li>
            <li>Write several boards with a line between them: <code>CBSE | Telangana</code>.</li>
            <li>If one row has a mistake, nothing is changed and you see which row it is.</li>
        </ul>
        <form method="post" action="{{ route('admin.books.import.run') }}" enctype="multipart/form-data" class="form">
            @csrf
            <div class="field">
                <label for="sheet">3. Upload the sheet</label>
                <input id="sheet" type="file" name="sheet" accept=".csv,text/csv" required>
                @error('sheet')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-actions"><button type="submit" class="btn">Load the sheet</button></div>
        </form>
    </section>
@endsection
