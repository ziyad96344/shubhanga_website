@extends('admin.layouts.app')

@php
    $editing = $category->exists;
    $one = Str::singular(strtolower(\App\Models\Category::KINDS[$category->kind]));
    $examples = ['board' => 'e.g. Gujarat', 'section' => 'e.g. Senior Secondary', 'class' => 'e.g. 11', 'subject' => 'e.g. Sanskrit', 'type' => 'e.g. Question banks'];
@endphp
@section('title', $editing ? 'Edit '.$one : 'Add '.$one)
@section('crumb', 'Categories')
@section('heading'){!! $editing ? 'Edit <em>'.e($category->displayLabel()).'</em>' : 'Add a <em>'.$one.'</em>' !!}@endsection
@section('actions')
    <a href="{{ route('admin.categories.index', ['kind' => $category->kind]) }}" class="btn btn--ghost btn--sm"><x-admin.icon name="arrow-left" size="14" /> All {{ strtolower(\App\Models\Category::KINDS[$category->kind]) }}</a>
@endsection

@section('content')
    <form method="post" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="card card-pad form" style="max-width: 760px;">
        @csrf
        @if ($editing)
            @method('put')
        @else
            <input type="hidden" name="kind" value="{{ $category->kind }}">
        @endif

        <div class="form-row">
            @unless ($editing)
                <div class="field">
                    <label for="name">Name</label>
                    <input id="name" name="name" value="{{ old('name') }}" class="input" required placeholder="{{ $examples[$category->kind] }}">
                    <small>Used in links, so it cannot be changed later. What visitors read can.</small>
                    @error('name')<span class="field-error">{{ $message }}</span>@enderror
                </div>
            @endunless
            <div class="field">
                <label for="label">Name on the website</label>
                <input id="label" name="label" value="{{ old('label', $category->label) }}" class="input" maxlength="80" placeholder="{{ $editing ? $category->name : 'Same as the name' }}">
                @error('label')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="sort_order">Order</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $category->sort_order) }}" class="input">
                <small>Smaller numbers come first.</small>
            </div>
        </div>
        @if ($category->kind === 'section')
            <div class="field">
                <label for="note">Line under it in the menu</label>
                <input id="note" name="note" value="{{ old('note', $category->note) }}" class="input" maxlength="160" placeholder="e.g. Grades 1 to 5">
            </div>
        @endif
        @if ($category->kind !== 'type')
            <div class="field">
                <label for="intro">Text at the top of its page</label>
                <textarea id="intro" name="intro" class="textarea" style="min-height: 80px;" maxlength="1000" placeholder="Leave empty to use the standard text.">{{ old('intro', $category->intro) }}</textarea>
            </div>
            <div class="field">
                <label for="seo_title">SEO title</label>
                <input id="seo_title" name="seo_title" value="{{ old('seo_title', $category->seo_title) }}" class="input" maxlength="160" data-count="60" placeholder="Made from the name if left empty">
            </div>
            <div class="field">
                <label for="seo_description">SEO description</label>
                <textarea id="seo_description" name="seo_description" class="textarea" style="min-height: 80px;" maxlength="320" data-count="155">{{ old('seo_description', $category->seo_description) }}</textarea>
            </div>
        @endif
        <label class="switch">
            <span>Show on the website<small>Off: not in the menus and filters. Its books stay on sale.</small></span>
            <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $category->is_active)>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn"><x-admin.icon name="check" size="15" /> {{ $editing ? 'Save' : 'Add '.$one }}</button>
            <a href="{{ route('admin.categories.index', ['kind' => $category->kind]) }}" class="btn btn--ghost">Cancel</a>
        </div>
    </form>
@endsection
