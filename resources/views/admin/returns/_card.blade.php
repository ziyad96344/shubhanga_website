{{-- One return request. Expects $return (with order and items); optional $showOrder. --}}
@php($tone = ['requested' => 'brand', 'approved' => 'warn', 'received' => 'ok'][$return->status] ?? 'muted')
<section class="card card-pad form">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
        <p>
            @if ($showOrder ?? false)<a href="{{ route('admin.orders.show', $return->order) }}" class="link">{{ $return->order->number }}</a> · {{ $return->order->name }} · @endif
            <strong>{{ $return->wants === 'refund' ? 'Wants a refund' : 'Wants a replacement' }}</strong>: {{ $return->reason }}
            <span class="muted">{{ $return->created_at->format('d M Y') }}</span>
        </p>
        <span class="badge badge--{{ $tone }}">{{ \App\Models\OrderReturn::STATUSES[$return->status] }}</span>
    </div>
    <ul class="mini-list" style="margin: 0;">
        @foreach ($return->lines() as [$item, $qty])
            <li><span><strong>{{ $item->name }}</strong><div class="muted">{{ $item->meta }}</div></span><span>{{ $qty }} × ₹{{ number_format($item->price) }}</span></li>
        @endforeach
    </ul>
    @if ($return->details)<p>“{{ $return->details }}”</p>@endif
    @if ($return->refunded)<p class="muted">₹{{ number_format($return->refunded) }} refunded.</p>@endif
    @if (in_array($return->status, ['requested', 'approved'], true))
        @php($received = $return->status === 'approved')
        <form method="post" action="{{ route('admin.returns.update', $return) }}" class="form">
            @csrf @method('patch')
            @if ($received)
                <div class="form-row">
                    <div class="field">
                        <label for="refund-{{ $return->id }}">Refund (₹)</label>
                        <input id="refund-{{ $return->id }}" type="number" min="0" max="{{ $return->order->refundable() }}" name="refund" value="{{ $return->wants === 'refund' ? min($return->value(), $return->order->refundable()) : 0 }}" class="input">
                        <small>{{ $return->order->payment_method === 'online' ? 'Sent through Razorpay when you save.' : 'Give this back yourself (cash, UPI or bank); it is recorded on the order.' }}</small>
                    </div>
                    <label class="switch"><span>Put the books back in stock<small>Leave off for damaged books.</small></span><input type="checkbox" name="restock" value="1"></label>
                </div>
            @endif
            <div class="field">
                <label for="note-{{ $return->id }}">Message to the customer</label>
                <input id="note-{{ $return->id }}" name="note" value="{{ $return->note }}" class="input" maxlength="500" placeholder="Optional, sent with the email">
            </div>
            <div class="form-actions">
                @if ($received)
                    <button type="submit" name="status" value="received" class="btn btn--sm" onclick="return confirm('Mark as received? A refund typed above is sent straight away and cannot be undone.')">Books received</button>
                @else
                    <button type="submit" name="status" value="approved" class="btn btn--sm">Approve</button>
                @endif
                <button type="submit" name="status" value="rejected" class="btn btn--ghost btn--sm">Decline</button>
            </div>
        </form>
    @elseif ($return->note)
        <p class="muted">Told the customer: {{ $return->note }}</p>
    @endif
</section>
