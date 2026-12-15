@extends('admin.layouts.app')

@php($one = Str::singular(strtolower(\App\Models\Category::KINDS[$kind])))
@section('title', 'Categories')
@section('crumb', 'Catalogue')
@section('heading')Book <em>categories</em>@endsection
@section('actions')
    <a href="{{ route('admin.categories.create', ['kind' => $kind]) }}" class="btn btn--sm"><x-admin.icon name="plus" size="14" /> Add {{ $one }}</a>
@endsection

@section('content')
    <nav class="tabs" aria-label="Kinds of category" style="margin-bottom: 18px;">
        @foreach (\App\Models\Category::KINDS as $key => $label)
            <a href="{{ route('admin.categories.index', ['kind' => $key]) }}" class="tab {{ $kind === $key ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </nav>

    <section class="card">
        @if ($categories->isEmpty())
            <div class="empty"><h3>Nothing here yet</h3><p>Add the first {{ $one }} to use it on books.</p></div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Order</th><th>Name</th><th class="num">Books</th><th>SEO</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($categories as $category)
                            @php($count = $category->books()->count())
                            <tr>
                                <td>{{ $category->sort_order }}</td>
                                <td><a href="{{ route('admin.categories.edit', $category) }}" class="strong">{{ $category->displayLabel() }}</a>@if ($category->note)<div class="muted">{{ $category->note }}</div>@endif</td>
                                <td class="num">{{ $count }}</td>
                                <td>@if ($kind === 'type')<span class="muted">No page</span>@elseif ($category->seo_title || $category->seo_description)<span class="badge badge--ok">Custom</span>@else<span class="muted">Automatic</span>@endif</td>
                                <td>@if ($category->is_active)<span class="badge badge--ok">Shown</span>@else<span class="badge badge--muted">Hidden</span>@endif</td>
                                <td>
                                    <div class="row-actions">
                                        <form method="post" action="{{ route('admin.categories.toggle', $category) }}">
                                            @csrf @method('patch')
                                            <button type="submit" class="icon-btn" title="{{ $category->is_active ? 'Hide' : 'Show' }}"><x-admin.icon :name="$category->is_active ? 'eye-off' : 'eye'" size="15" /></button>
                                        </form>
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="icon-btn" title="Edit"><x-admin.icon name="edit" size="15" /></a>
                                        @unless ($count)
                                            <form method="post" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete “{{ $category->displayLabel() }}”?">
                                                @csrf @method('delete')
                                                <button type="submit" class="icon-btn icon-btn--danger" title="Delete"><x-admin.icon name="trash" size="15" /></button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    <p class="muted" style="margin-top: 14px;">Hiding one takes it out of the website's menus and filters. Its books stay on sale. One that has books cannot be deleted.</p>
@endsection
