@extends('admin.layouts.app')

@section('title', 'Returns')
@section('crumb', 'Sales')
@section('heading')Return <em>requests</em>@endsection

@section('content')
    <div class="tabs">
        <a href="{{ route('admin.returns.index') }}" class="tab {{ request('status') ? '' : 'is-active' }}">All <b>{{ $counts->sum() }}</b></a>
        @foreach (\App\Models\OrderReturn::STATUSES as $key => $label)
            <a href="{{ route('admin.returns.index', ['status' => $key]) }}" class="tab {{ request('status') === $key ? 'is-active' : '' }}">{{ $label }} <b>{{ $counts[$key] ?? 0 }}</b></a>
        @endforeach
    </div>
    @forelse ($returns as $return)
        @include('admin.returns._card', ['return' => $return, 'showOrder' => true])
    @empty
        <section class="card"><div class="empty"><h3>No return requests</h3><p>Customers can ask for one from their order page for {{ config('site.return_days') }} days after delivery.</p></div></section>
    @endforelse
    @include('admin.partials.pager', ['paginator' => $returns])
@endsection
