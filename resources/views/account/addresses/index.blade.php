@extends('account.layout', [
    'pageTitle' => 'Addresses',
    'crumbs' => ['Addresses' => null],
    'eyebrow' => 'Address book',
    'heading' => 'Saved <em>addresses</em>',
])

@section('account')
    <div class="address-grid">
        @foreach ($addresses as $address)
            <article class="address-card {{ $address->is_default ? 'is-default' : '' }}">
                <div class="address-card-head">
                    <span class="chip">{{ $address->label }}</span>
                    @if ($address->is_default)<span class="address-default">Default</span>@endif
                </div>
                <p><strong>{{ $address->name }}</strong><br>{{ $address->oneLine() }}</p>
                <p class="aside-muted">{{ $address->phone }}</p>
                <div class="address-actions">
                    <a href="{{ route('account.addresses.edit', $address) }}">Edit</a>
                    @unless ($address->is_default)
                        <form method="post" action="{{ route('account.addresses.default', $address) }}">
                            @csrf @method('patch')
                            <button type="submit">Make default</button>
                        </form>
                    @endunless
                    <form method="post" action="{{ route('account.addresses.destroy', $address) }}" onsubmit="return confirm('Remove this address?')">
                        @csrf @method('delete')
                        <button type="submit">Remove</button>
                    </form>
                </div>
            </article>
        @endforeach

        <a href="{{ route('account.addresses.create') }}" class="address-card address-card--add">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Add a new address
        </a>
    </div>
@endsection
