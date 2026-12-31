{{-- Shared by the landing page and the book pages: WhatsApp, the cart, the review form, the checkout popup and the data the script reads. --}}
<a href="{{ $wa }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp"
   class="group fixed right-5 bottom-5{{ ($raised ?? false) ? ' max-lg:bottom-24' : '' }} z-40 flex items-center rounded-full bg-whatsapp p-3.5 text-white shadow-[0_16px_34px_-12px_rgba(31,168,85,.7)] transition hover:pr-6">
    <span class="absolute inset-0 animate-ping rounded-full bg-whatsapp/40 [animation-duration:2.4s]"></span>
    <svg class="relative" width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.4.6-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3Z"/></svg>
    <span class="relative max-w-0 overflow-hidden whitespace-nowrap font-semibold transition-[max-width,margin] duration-300 group-hover:ml-2 group-hover:max-w-40">Chat with us</span>
</a>

{{-- Cart: slides in from the right. The script fills the lines from the server's answer. --}}
<dialog class="m-0 ml-auto h-dvh max-h-dvh w-[min(26rem,100%)] max-w-full overflow-hidden bg-white p-0 text-ink shadow-2xl backdrop:bg-ink/50 backdrop:backdrop-blur-sm" data-cart data-lenis-prevent aria-labelledby="cart-title">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between border-b border-ink/10 px-5 py-4">
            <h2 id="cart-title" class="font-display text-3xl uppercase leading-none">Your <em class="normal-case text-brand">cart</em></h2>
            <button type="button" class="grid size-10 place-items-center rounded-full bg-cream hover:bg-sand" data-cart-close aria-label="Close cart">✕</button>
        </div>

        <ul class="flex-1 divide-y divide-ink/10 overflow-y-auto overscroll-contain px-5" data-cart-lines></ul>

        <div class="hidden flex-1 flex-col items-center justify-center gap-3 px-8 text-center" data-cart-empty>
            @include('cbse.partials.cart-icon', ['size' => 56, 'stroke' => 1.4, 'class' => 'text-ink/20'])
            <p class="font-display text-3xl">Your cart is empty</p>
            <p class="text-sm text-ink-soft">Add the books your child needs, then check out once.</p>
            <a href="{{ $base ?? '' }}#books" class="mt-2 rounded-full bg-ink px-6 py-3 font-semibold text-white hover:bg-brand" data-cart-close>See the books</a>
        </div>

        <div class="grid gap-3 border-t border-ink/10 bg-cream p-5" data-cart-foot>
            <div class="flex items-baseline justify-between">
                <span class="text-ink-soft">Subtotal</span>
                <span class="text-2xl font-bold" data-cart-total></span>
            </div>
            <p class="-mt-2 text-sm font-semibold text-leaf empty:hidden" data-cart-save></p>
            <p class="text-xs text-ink-soft">Delivery and any coupon are worked out at checkout.</p>
            <button type="button" class="flex items-center justify-center gap-2 rounded-full bg-brand px-6 py-4 font-semibold text-white transition hover:bg-brand-deep active:scale-[.98]" data-cart-checkout>
                Checkout
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </div>
    </div>
    <template data-cart-line>
        <li class="flex gap-4 py-4">
            <img src="" alt="" width="64" height="85" class="h-[5.3rem] w-16 shrink-0 rounded-sm object-cover shadow-[0_10px_18px_-10px_rgba(34,21,24,.5)]" data-l-image>
            <div class="grid flex-1 content-start gap-1">
                <p class="text-sm font-semibold leading-snug" data-l-name></p>
                <p class="text-sm"><span class="font-bold" data-l-price></span> <s class="text-xs text-ink-soft/70" data-l-mrp></s></p>
                <div class="mt-1 flex items-center justify-between">
                    <div class="flex items-center gap-1 rounded-full border border-ink/15 p-0.5">
                        <button type="button" class="grid size-8 place-items-center rounded-full text-lg hover:bg-cream" data-l-step="-1" aria-label="One less">−</button>
                        <output class="w-7 text-center text-sm font-semibold" data-l-qty></output>
                        <button type="button" class="grid size-8 place-items-center rounded-full text-lg hover:bg-cream disabled:opacity-30" data-l-step="1" aria-label="One more">+</button>
                    </div>
                    <button type="button" class="text-sm text-ink-soft underline underline-offset-4 hover:text-brand" data-l-remove>Remove</button>
                </div>
            </div>
        </li>
    </template>
</dialog>

{{-- Write a review. No account needed; it shows once our team approves it. --}}
@php($re = $errors->review)
@php($reField = 'w-full min-w-0 rounded-xl border border-ink/15 bg-white px-4 py-3 outline-none transition placeholder:text-ink-soft/50 focus:border-ink focus:ring-4 focus:ring-ink/5 aria-invalid:border-brand aria-invalid:bg-brand/[.03]')
<dialog class="m-auto max-h-[calc(100dvh-1.5rem)] w-[min(34rem,100%-1.5rem)] overflow-y-auto overscroll-contain rounded-3xl bg-white p-0 text-ink shadow-2xl backdrop:bg-ink/60 backdrop:backdrop-blur-sm" data-review data-lenis-prevent aria-labelledby="review-title" @if ($re->any()) data-open-now @endif>
    <form method="post" action="{{ route('cbse.review') }}" class="grid gap-5 p-6 sm:p-8" novalidate data-review-form>
        @csrf
        <div class="flex items-start justify-between gap-4">
            <div class="grid gap-1">
                <h2 id="review-title" class="font-display text-4xl uppercase leading-none">Write a <em class="normal-case text-brand">review</em></h2>
                <p class="text-sm text-ink-soft">It shows on this page once our team has read it.</p>
            </div>
            <button type="button" class="grid size-9 shrink-0 place-items-center rounded-full bg-cream hover:bg-sand" data-review-close aria-label="Close">✕</button>
        </div>

        {{-- Bots fill every field; people never see this one --}}
        <div class="absolute -left-[9999px]" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        <fieldset class="grid gap-2" data-field="review_rating">
            <legend class="mb-2 text-sm font-medium">Your rating</legend>
            <div class="flex w-fit flex-row-reverse justify-end gap-1 [&>input:checked~label]:text-[#f2a516] [&>label:hover]:text-[#f2a516] [&>label:hover~label]:text-[#f2a516]">
                @for ($n = 5; $n >= 1; $n--)
                    <input type="radio" id="rv-star-{{ $n }}" name="review_rating" value="{{ $n }}" class="peer sr-only" @checked((int) old('review_rating') === $n) required>
                    <label for="rv-star-{{ $n }}" class="cursor-pointer text-ink/15 transition hover:scale-110 [input:focus-visible+&]:rounded-md [input:focus-visible+&]:ring-2 [input:focus-visible+&]:ring-ink" title="{{ $n }} {{ Str::plural('star', $n) }}">
                        <span class="sr-only">{{ $n }} {{ Str::plural('star', $n) }}</span>
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2.5 2.9 6 6.6.8-4.9 4.5 1.3 6.5L12 17l-5.9 3.3 1.3-6.5-4.9-4.5 6.6-.8z"/></svg>
                    </label>
                @endfor
            </div>
            <span class="text-xs text-brand empty:hidden" data-error>{{ $re->first('review_rating') }}</span>
        </fieldset>

        <div class="grid gap-1.5" data-field="review_book">
            <label for="rv-book" class="text-sm font-medium">Which book did you use?</label>
            <span class="relative">
                <select id="rv-book" name="review_book" required class="{{ $reField }} appearance-none pr-9" aria-describedby="rv-book-error" @if ($re->has('review_book')) aria-invalid="true" @endif>
                    <option value="">Choose a book</option>
                    @foreach ($books as $book)
                        <option value="{{ $book['id'] }}" @selected((int) old('review_book', $reviewBook ?? 0) === $book['id'])>{{ $book['name'] }}</option>
                    @endforeach
                </select>
                <svg class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-ink-soft" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </span>
            <span id="rv-book-error" class="text-xs text-brand empty:hidden" data-error>{{ $re->first('review_book') }}</span>
        </div>

        <div class="grid gap-1.5" data-field="review_name">
            <label for="rv-name" class="text-sm font-medium">Your name</label>
            <input id="rv-name" name="review_name" autocomplete="name" maxlength="120" placeholder="For example, Priya S. (parent)" required value="{{ old('review_name') }}"
                   class="{{ $reField }}" aria-describedby="rv-name-error" @if ($re->has('review_name')) aria-invalid="true" @endif>
            <span id="rv-name-error" class="text-xs text-brand empty:hidden" data-error>{{ $re->first('review_name') }}</span>
        </div>

        <div class="grid gap-1.5" data-field="review_text">
            <div class="flex items-baseline justify-between gap-3">
                <label for="rv-text" class="text-sm font-medium">Your review</label>
                <span class="text-xs tabular-nums text-ink-soft" data-review-count>0 / 1000</span>
            </div>
            <textarea id="rv-text" name="review_text" rows="5" maxlength="1000" required placeholder="What helped most? The solved papers, the revision tools, a chapter that finally made sense?"
                      class="{{ $reField }} resize-y" aria-describedby="rv-text-error" @if ($re->has('review_text')) aria-invalid="true" @endif>{{ old('review_text') }}</textarea>
            <span id="rv-text-error" class="text-xs text-brand empty:hidden" data-error>{{ $re->first('review_text') }}</span>
        </div>

        <button type="submit" class="rounded-full bg-brand px-6 py-4 font-semibold text-white transition hover:bg-brand-deep disabled:opacity-60">Send review</button>
    </form>
</dialog>

{{-- Checkout popup (tablets and up). Phones go to the checkout page instead. --}}
<dialog class="m-auto max-h-[calc(100dvh-1.5rem)] w-[min(920px,100%-1.5rem)] overflow-y-auto overscroll-contain rounded-3xl bg-white p-0 text-ink shadow-2xl backdrop:bg-ink/60 backdrop:backdrop-blur-sm" data-checkout data-lenis-prevent aria-labelledby="checkout-title"
        data-page-url="{{ route('cbse.checkout', '__slug__') }}"
        data-reopen="{{ old('items') ? json_encode(old('items')) : '' }}" data-old-coupon="{{ old('coupon_code') }}">
    @include('cbse.partials.checkout')
</dialog>

<script type="application/json" data-cart-json>{!! json_encode($cart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/json" data-books>{!! \App\Http\Controllers\CbseController::checkoutJson([...$books, $set]) !!}</script>
