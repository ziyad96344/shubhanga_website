@extends('admin.layouts.app')

@php

    $editing = $row->exists;

@endphp
@section('title', ($editing ? 'Edit ' : 'Add ').$singular)
@section('crumb', $plural)
@section('heading'){!! $editing ? 'Edit <em>'.e(Str::limit($row->title, 40)).'</em>' : 'Add <em>'.e($singular).'</em>' !!}@endsection
@section('actions')
    <a href="{{ route('admin.content.index', $kind) }}" class="btn btn--ghost btn--sm"><x-admin.icon name="arrow-left" size="14" /> {{ $plural }}</a>
@endsection

@section('content')
    <form method="post" action="{{ $editing ? route('admin.content.update', [$kind, $row->id]) : route('admin.content.store', $kind) }}" enctype="multipart/form-data" class="card card-pad form" style="max-width: 900px;">
        @csrf
        @if ($editing) @method('put') @endif

        <div class="field">
            <label for="title">{{ $titleLabel }}</label>
            <input id="title" name="title" value="{{ old('title', $row->title) }}" class="input" maxlength="200" required>
            @error('title')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        @foreach ($fields as $key => $field)
            @php
                [$label, $type, $rules, $hint] = array_pad($field, 4, null);
                $value = old($key, $type === 'slug' ? $row->slug : ($row->data[$key] ?? null));
            @endphp
            @if ($type === 'toggle')
                <label class="switch">
                    <span>{{ $label }}@if ($hint)<small>{{ $hint }}</small>@endif</span>
                    <input type="checkbox" name="{{ $key }}" value="1" @checked($errors->any() ? old($key) : $value)>
                </label>
                @continue
            @endif
            <div class="field">
                @if ($type === 'states')<span class="field-label">{{ $label }}</span>@else<label for="f-{{ $key }}">{{ $label }}</label>@endif
                @if ($type === 'markdown' || $type === 'textarea')
                    <textarea id="f-{{ $key }}" name="{{ $key }}" class="textarea" style="min-height: {{ $type === 'markdown' ? 380 : 90 }}px;" @required(str_starts_with((string) $rules, 'required')) @if ($key === 'seo_description') data-count="155" @endif>{{ $value }}</textarea>
                @elseif ($type === 'states')
                    <div class="checks">
                        @foreach (\App\Models\Content::states() as $state)
                            <label class="check"><input type="checkbox" name="{{ $key }}[]" value="{{ $state }}" @checked(in_array($state, (array) $value, true))> {{ $state }}</label>
                        @endforeach
                    </div>
                @elseif ($type === 'select')
                    <select id="f-{{ $key }}" name="{{ $key }}" class="select">
                        @foreach ($field[4] as $option => $text)<option value="{{ $option }}" @selected($value === $option)>{{ $text }}</option>@endforeach
                    </select>
                @elseif ($type === 'image' || $type === 'pdf')
                    @if ($value && is_string($value))
                        @if ($type === 'image')<img src="{{ $value }}" alt="" style="max-width: 280px; border-radius: 12px;">@else<a href="{{ $value }}" target="_blank" class="link">{{ basename($value) }}</a>@endif
                        <label class="check"><input type="checkbox" name="remove_{{ $key }}" value="1"> Remove it</label>
                    @endif
                    <input id="f-{{ $key }}" type="file" name="{{ $key }}" accept="{{ $type === 'image' ? 'image/jpeg,image/png,image/webp' : 'application/pdf' }}">
                @else
                    <input id="f-{{ $key }}" type="{{ $type === 'slug' ? 'text' : $type }}" name="{{ $key }}" value="{{ $value }}" class="input" @required(str_starts_with((string) $rules, 'required')) @if ($type === 'slug') placeholder="made from the title if left empty" @endif @if ($key === 'seo_title') data-count="60" @endif>
                @endif
                @if ($hint)<small>{{ $hint }}</small>@endif
                @error($key)<span class="field-error">{{ $message }}</span>@enderror
            </div>
        @endforeach

        <div class="form-row">
            <div class="field">
                <label for="sort_order">Order</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $row->sort_order) }}" class="input">
                <small>Smaller numbers come first.</small>
            </div>
            <label class="switch">
                <span>Show on the website<small>Off: saved here but not used.</small></span>
                <input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $row->is_active)>
            </label>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn"><x-admin.icon name="check" size="15" /> Save</button>
            <a href="{{ route('admin.content.index', $kind) }}" class="btn btn--ghost">Cancel</a>
        </div>
    </form>
@endsection
