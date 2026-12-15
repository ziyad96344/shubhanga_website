@extends('admin.layouts.app')

@section('title', 'Staff')
@section('crumb', 'Admin')
@section('heading')Staff <em>accounts</em>@endsection
@section('actions')
    <a href="{{ route('admin.staff.create') }}" class="btn btn--sm"><x-admin.icon name="plus" size="14" /> Add staff</a>
@endsection

@section('content')
    <section class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Person</th><th>Can open</th><th>Two-step sign-in</th><th>Last sign in</th><th></th></tr></thead>
                <tbody>
                    @foreach ($staff as $member)
                        <tr>
                            <td><a href="{{ route('admin.staff.edit', $member) }}" class="strong">{{ $member->name }}</a><div class="muted">{{ $member->email }}</div></td>
                            <td style="max-width: 360px;">@if ($member->isAdmin())<span class="badge badge--brand">Owner: everything</span>@else<span class="muted">{{ collect($member->permissions)->map(fn ($p) => \App\Models\User::AREAS[$p] ?? null)->filter()->implode(', ') ?: 'Only the dashboard' }}</span>@endif</td>
                            <td><span class="badge {{ $member->two_factor_secret ? 'badge--ok' : 'badge--muted' }}">{{ $member->two_factor_secret ? 'On' : 'Off' }}</span></td>
                            <td>{{ $member->last_login_at?->format('d M Y, g:i a') ?? 'Never' }}</td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('admin.staff.edit', $member) }}" class="icon-btn" title="Edit"><x-admin.icon name="edit" size="15" /></a>
                                    @if ($member->id !== auth()->id())
                                        <form method="post" action="{{ route('admin.staff.destroy', $member) }}" data-confirm="Remove the account of {{ $member->name }}?">
                                            @csrf @method('delete')
                                            <button type="submit" class="icon-btn icon-btn--danger" title="Remove"><x-admin.icon name="trash" size="15" /></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
