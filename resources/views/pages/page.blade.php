@extends('layouts.app', [
    'title' => ($page['seo_title'] ?? null) ?: $page['title'].' | '.config('site.full_name'),
    'description' => ($page['seo_description'] ?? null) ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags(\App\Support\Text::page($page['body'] ?? '')))), 155),
])

@section('content')
    @include('partials.page-head', [
        'crumbs' => $policies->isNotEmpty() ? ['Policies' => null, $page['title'] => null] : [$page['title'] => null],
        'eyebrow' => $policies->isNotEmpty() ? 'Policies' : config('site.name'),
        'title' => e($page['title']),
    ])

    <section class="wrap {{ $policies->isNotEmpty() ? 'policy-layout' : 'narrow-page' }}">
        @if ($policies->isNotEmpty())
            <nav class="policy-nav" aria-label="Policies">
                <ul>
                    @foreach ($policies as $item)
                        <li><a href="{{ route('policy', $item['slug']) }}" @if ($item['slug'] === $page['slug']) aria-current="page" @endif>{{ $item['title'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <article class="prose">
            {{ \App\Support\Text::page($page['body'] ?? '') }}
            <p class="prose-muted">@if ($page['updated'] ?? null)Last updated {{ \Carbon\Carbon::parse($page['updated'])->format('j F Y') }}. @endif Questions? <a href="{{ route('forms.show', 'contact') }}">Contact us</a>.</p>
        </article>
    </section>
@endsection
