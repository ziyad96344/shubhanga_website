@extends('layouts.app', ['title' => 'Free resources | '.config('site.full_name'), 'description' => 'Ask for the Shubhanga catalogue, sample chapters and teacher material. Our team sends them to you.'])

@section('content')
    @include('partials.page-head', [
        'crumbs' => ['Free resources' => null],
        'eyebrow' => 'On request',
        'title' => 'Free <em>resources</em>',
        'intro' => 'Catalogue, sample chapters and teacher resources. Tell us which one you need and our team will send it to you.',
    ])

    <section class="wrap resource-page">
        @foreach ($groups as $group => $items)
            <div class="resource-group">
                <h2>{{ $group }}</h2>
                <ul class="res-list">
                    @foreach ($items as $res)
                        <li>
                            <a href="{{ \App\Support\Files::resourceUrl($res) }}">
                                <span><strong>{{ $res['title'] }}</strong><span>{{ $res['meta'] ?? '' }}</span></span>
                                <span class="res-icon" aria-hidden="true">
                                    @if ($res['teachers'] ?? false)
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#221518" stroke-width="2" stroke-linecap="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                    @else
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#221518" stroke-width="2.4" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </section>
@endsection
