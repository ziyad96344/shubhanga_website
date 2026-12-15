@extends('layouts.app', ['title' => config('home.title'), 'description' => config('home.description')])

@php($slides = \App\Models\Slide::forHome())

@section('body_class', 'has-hero')

@push('head')
    <link rel="preload" as="image" href="{{ $slides->first()->image }}" fetchpriority="high">
@endpush

@section('content')
    @include('home.hero')
    @foreach (['releases' => 'new-releases', 'journey' => 'journey', 'trending' => 'trending', 'inside' => 'look-inside', 'early' => 'early-learning', 'stories' => 'stories', 'schools' => 'schools', 'resources' => 'resources'] as $key => $part)
        @includeWhen(config("home.$key.on"), 'home.'.$part)
    @endforeach
@endsection
