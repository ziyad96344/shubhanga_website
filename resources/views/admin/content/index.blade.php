@extends('admin.layouts.app')

@section('title', $plural)
@section('crumb', $kind === 'zone' ? 'Store' : 'Website')
@section('heading'){{ $plural }}@endsection
@section('actions')
    <a href="{{ route('admin.content.create', $kind) }}" class="btn btn--sm"><x-admin.icon name="plus" size="14" /> Add {{ $singular }}</a>
@endsection

@section('content')
    @if ($help)<p class="muted">{{ $help }}</p>@endif
    <section class="card">
        @if ($rows->isEmpty())
            <div class="empty"><h3>Nothing here yet</h3><p>Add the first {{ $singular }}.</p></div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Order</th><th>{{ $titleLabel }}</th><th>Details</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php
                                $data = $row->data ?? [];
                                $details = match ($kind) {
                                    'page' => (! empty($data['policy']) ? '/policies/' : '/pages/').$row->slug,
                                    'post' => trim(($data['tag'] ?? '').' · '.(($data['date'] ?? '') ?: 'no date'), ' ·'),
                                    'menu' => ($fields['place'][4][$data['place'] ?? ''] ?? '').': '.($data['url'] ?? ''),
                                    'zone' => collect([
                                        implode(', ', $data['states'] ?? []), filled($data['pincodes'] ?? null) ? 'PIN '.Str::limit($data['pincodes'], 40) : null,
                                        ! empty($data['no_delivery']) ? 'no delivery' : (isset($data['fee']) ? '₹'.$data['fee'] : null), ! empty($data['no_cod']) ? 'no cash on delivery' : null,
                                    ])->filter()->implode(' · '),
                                    'download' => ($data['group'] ?? '').(! empty($data['file']) ? ' · file added' : ' · on request'),
                                    default => Str::limit($data['answer'] ?? $data['quote'] ?? $data['text'] ?? implode(', ', array_filter([$data['city'] ?? null, $data['state'] ?? null, $data['phone'] ?? null])), 90),
                                };
                            @endphp
                            <tr>
                                <td>{{ $row->sort_order }}</td>
                                <td><a href="{{ route('admin.content.edit', [$kind, $row->id]) }}" class="strong">{{ $row->title }}</a></td>
                                <td class="muted" style="max-width: 420px;">{{ $details }}</td>
                                <td>@if ($row->is_active)<span class="badge badge--ok">On</span>@else<span class="badge badge--muted">Off</span>@endif</td>
                                <td>
                                    <div class="row-actions">
                                        @if (in_array($kind, ['page', 'post'], true) && $row->is_active)
                                            <a href="{{ route($kind === 'post' ? 'blog.show' : (empty($data['policy']) ? 'page' : 'policy'), $row->slug) }}" target="_blank" class="icon-btn" title="View on website"><x-admin.icon name="external" size="15" /></a>
                                        @endif
                                        <form method="post" action="{{ route('admin.content.toggle', [$kind, $row->id]) }}">
                                            @csrf @method('patch')
                                            <button type="submit" class="icon-btn" title="{{ $row->is_active ? 'Turn off' : 'Turn on' }}"><x-admin.icon :name="$row->is_active ? 'eye-off' : 'eye'" size="15" /></button>
                                        </form>
                                        <a href="{{ route('admin.content.edit', [$kind, $row->id]) }}" class="icon-btn" title="Edit"><x-admin.icon name="edit" size="15" /></a>
                                        <form method="post" action="{{ route('admin.content.destroy', [$kind, $row->id]) }}" data-confirm="Delete “{{ $row->title }}”? This cannot be undone.">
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
@endsection
