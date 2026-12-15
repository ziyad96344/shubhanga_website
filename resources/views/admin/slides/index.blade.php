@extends('admin.layouts.app')

@section('title', 'Home slider')
@section('crumb', 'Website')
@section('heading')Home <em>slider</em>@endsection
@section('actions')
    <a href="{{ route('admin.slides.create') }}" class="btn btn--sm"><x-admin.icon name="plus" size="14" /> Add slide</a>
@endsection

@section('content')
    <section class="card">
        @if ($slides->isEmpty())
            <div class="empty"><h3>No slides</h3><p>The home page shows its standard banner until you add one.</p></div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Order</th><th>Slide</th><th>Buttons</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($slides as $slide)
                            <tr>
                                <td>{{ $slide->sort_order }}</td>
                                <td>
                                    <a href="{{ route('admin.slides.edit', $slide) }}" class="cell-book">
                                        <img src="{{ $slide->image }}" alt="" style="width: 112px; height: 63px;">
                                        <span><strong>{{ \App\Support\Text::plain($slide->title) }}</strong><span class="muted">{{ $slide->eyebrow }}</span></span>
                                    </a>
                                </td>
                                <td class="muted">{{ collect([$slide->button_label, $slide->button2_label])->filter()->implode(', ') ?: 'None' }}</td>
                                <td>@if ($slide->is_active)<span class="badge badge--ok">On</span>@else<span class="badge badge--muted">Off</span>@endif</td>
                                <td>
                                    <div class="row-actions">
                                        <form method="post" action="{{ route('admin.slides.toggle', $slide) }}">
                                            @csrf @method('patch')
                                            <button type="submit" class="icon-btn" title="{{ $slide->is_active ? 'Turn off' : 'Turn on' }}"><x-admin.icon :name="$slide->is_active ? 'eye-off' : 'eye'" size="15" /></button>
                                        </form>
                                        <a href="{{ route('admin.slides.edit', $slide) }}" class="icon-btn" title="Edit"><x-admin.icon name="edit" size="15" /></a>
                                        <form method="post" action="{{ route('admin.slides.destroy', $slide) }}" data-confirm="Delete this slide and its photo?">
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
    </section>
    <p class="muted" style="margin-top: 14px;">With two or more slides on, the banner changes every 7 seconds. With all of them off, the standard banner shows.</p>
@endsection
