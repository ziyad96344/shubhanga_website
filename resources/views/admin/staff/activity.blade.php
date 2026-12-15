@extends('admin.layouts.app')

@section('title', 'Activity')
@section('crumb', 'Admin')
@section('heading')Activity <em>log</em>@endsection

@section('content')
    <form method="get" class="card card-pad toolbar">
        <div class="filters">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Person or change" class="input">
            <button type="submit" class="btn btn--ghost btn--sm"><x-admin.icon name="search" size="14" /> Search</button>
        </div>
    </form>
    <section class="card">
        @if ($logs->isEmpty())
            <div class="empty"><h3>Nothing yet</h3><p>Changes made in the admin panel are listed here.</p></div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>When</th><th>Who</th><th>What</th><th>IP</th></tr></thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr><td style="white-space: nowrap;">{{ $log->created_at->format('d M Y, g:i a') }}</td><td class="strong">{{ $log->name }}</td><td>{{ $log->text }}</td><td class="muted">{{ $log->ip }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @include('admin.partials.pager', ['paginator' => $logs])
    </section>
@endsection
