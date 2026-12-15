@props(['name', 'books', 'quantities' => null, 'label' => 'Books', 'help' => null])
{{--
    Search and add books to a form. Sends name[] = book id, or with
    :quantities (slug => copies) name[book id] = copies. Behaviour in admin.js.
--}}
<div class="field" data-picker="{{ $name }}" @if ($quantities !== null) data-picker-qty @endif>
    <label for="pick-{{ $name }}">{{ $label }}</label>
    <div class="checks" data-picker-list style="grid-template-columns: 1fr;">
        @foreach ($books as $book)
            @php($text = $book->displayName().', '.\App\Support\Catalog::classLabel($book->class))
            <div class="check" data-id="{{ $book->id }}">
                <span style="flex: 1;">{{ $text }}</span>
                @if ($quantities !== null)
                    <input type="number" name="{{ $name }}[{{ $book->id }}]" value="{{ old($name.'.'.$book->id, $quantities[$book->slug] ?? 1) }}" min="1" max="10000" class="input" style="width: 90px; height: auto; padding-block: 6px;" aria-label="Copies of {{ $text }}">
                @else
                    <input type="hidden" name="{{ $name }}[]" value="{{ $book->id }}">
                @endif
                <button type="button" class="icon-btn icon-btn--danger" data-picker-remove aria-label="Remove {{ $text }}"><x-admin.icon name="trash" size="14" /></button>
            </div>
        @endforeach
    </div>
    <input id="pick-{{ $name }}" type="text" class="input" list="all-books" placeholder="Type a title and pick it from the list" autocomplete="off" data-picker-input>
    @if ($help)<small>{{ $help }}</small>@endif
    @error($name)<span class="field-error">{{ $message }}</span>@enderror
    @once
        <datalist id="all-books">
            @foreach (\App\Models\Book::orderByDesc('is_active')->orderBy('sort_order')->get(['id', 'title', 'subject', 'class', 'is_active']) as $option)
                <option value="{{ $option->displayName() }}, {{ \App\Support\Catalog::classLabel($option->class) }}{{ $option->is_active ? '' : ' (hidden)' }} #{{ $option->id }}"></option>
            @endforeach
        </datalist>
        <template id="picker-remove"><x-admin.icon name="trash" size="14" /></template>
    @endonce
</div>
