@extends('admin.layouts.app')

@php($editing = $slide->exists)
@section('title', $editing ? 'Edit slide' : 'Add slide')
@section('crumb', 'Home slider')
@section('heading'){!! $editing ? 'Edit <em>slide</em>' : 'Add a <em>slide</em>' !!}@endsection
@section('actions')
    <a href="{{ route('admin.slides.index') }}" class="btn btn--ghost btn--sm"><x-admin.icon name="arrow-left" size="14" /> All slides</a>
@endsection

@section('content')
    <form method="post" action="{{ $editing ? route('admin.slides.update', $slide) : route('admin.slides.store') }}" enctype="multipart/form-data" class="card card-pad form" style="max-width: 860px;">
        @csrf
        @if ($editing) @method('put') @endif

        <div class="cover-drop">
            <img id="slide-preview" src="{{ $slide->image ?: asset('images/site/hero-library.webp') }}" alt="" style="width: 100%; max-width: 520px; aspect-ratio: 16 / 9; {{ $slide->image ? '' : 'opacity: .25;' }}">
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-cover-input="#slide-preview" aria-label="Slide photo" onchange="document.getElementById('slide-preview').style.opacity = 1">
            <small class="muted">Wide photo, 1920 × 1080 or larger, up to 8 MB. A red tint goes over it so the text stays readable.</small>
        </div>
        @error('photo')<span class="field-error">{{ $message }}</span>@enderror

        <div class="field">
            <label for="eyebrow">Small line</label>
            <input id="eyebrow" name="eyebrow" value="{{ old('eyebrow', $slide->eyebrow) }}" class="input" maxlength="80">
        </div>
        <div class="field">
            <label for="title">Heading</label>
            <textarea id="title" name="title" class="textarea" style="min-height: 76px;" maxlength="160" required>{{ old('title', $slide->title) }}</textarea>
            <small>Words between *stars* get the highlight colour. Press Enter to start a new line. Two short lines fit best.</small>
            @error('title')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="text">Text</label>
            <textarea id="text" name="text" class="textarea" style="min-height: 76px;" maxlength="320">{{ old('text', $slide->text) }}</textarea>
        </div>
        @foreach (['button' => 'First button', 'button2' => 'Second button'] as $key => $name)
            <div class="form-row">
                @foreach (['label' => ['text', 'e.g. Browse books'], 'url' => ['link', 'e.g. /books or https://...']] as $part => [$what, $example])
                    @php($field = $key.'_'.$part)
                    <div class="field">
                        <label for="{{ $field }}">{{ $name }}: {{ $what }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $slide->$field) }}" class="input" placeholder="{{ $example }}">
                        @error($field)<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                @endforeach
            </div>
        @endforeach
        <div class="form-row">
            <div class="field">
                <label for="sort_order">Order</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $slide->sort_order) }}" class="input">
                <small>Smaller numbers come first.</small>
            </div>
            <label class="switch">
                <span>Show this slide<small>Off: saved here but not on the home page.</small></span>
                <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $slide->is_active)>
            </label>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn"><x-admin.icon name="check" size="15" /> {{ $editing ? 'Save slide' : 'Add slide' }}</button>
            <a href="{{ route('admin.slides.index') }}" class="btn btn--ghost">Cancel</a>
        </div>
    </form>
@endsection
