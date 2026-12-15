<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CouponController extends Controller
{
    public function index()
    {
        return view('admin.coupons.index', ['coupons' => Coupon::latest()->get()]);
    }

    public function create()
    {
        return $this->form(new Coupon(['type' => 'percent', 'is_active' => true]));
    }

    public function store(Request $request)
    {
        $coupon = Coupon::create($this->validated($request));

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon '.$coupon->code.' created.');
    }

    public function edit(Coupon $coupon)
    {
        return $this->form($coupon);
    }

    private function form(Coupon $coupon)
    {
        return view('admin.coupons.form', [
            'coupon' => $coupon,
            'choices' => collect(['section', 'board', 'class', 'subject', 'type'])->mapWithKeys(fn ($kind) => [$kind => array_map('strval', array_keys(config('catalog.categories')[$kind] ?? []))])->all(),
            'books' => $coupon->applies_kind === 'books' ? Book::whereIn('id', $coupon->applies_to ?? [])->get() : collect(),
        ]);
    }

    public function update(Request $request, Coupon $coupon)
    {
        $coupon->update($this->validated($request, $coupon));

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon '.$coupon->code.' updated.');
    }

    public function destroy(Coupon $coupon)
    {
        $coupon->delete();

        return back()->with('success', 'Coupon deleted.');
    }

    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->code))]);

        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'type' => ['required', Rule::in(['percent', 'flat'])],
            'value' => ['required', 'integer', $request->boolean('free_shipping') ? 'min:0' : 'min:1', $request->type === 'percent' ? 'max:90' : 'max:100000'],
            'min_cart_value' => ['nullable', 'integer', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'max_discount' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'per_customer' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'applies_kind' => ['nullable', Rule::in(array_keys(Coupon::LIMITS))],
            'applies' => ['nullable', 'array'],
        ], ['expires_at.after_or_equal' => 'It must end after it starts.', 'value.max' => 'A percentage coupon can be at most 90%.']);

        foreach (['is_active', 'first_order', 'free_shipping', 'automatic'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }
        $data += ['starts_at' => null, 'max_discount' => null, 'per_customer' => null, 'applies_kind' => null];
        $kind = $data['applies_kind'];
        $data['applies_to'] = $kind ? array_values(array_map('strval', (array) ($data['applies'][$kind] ?? []))) : null;
        if ($kind && ! $data['applies_to']) {
            throw ValidationException::withMessages(['applies_kind' => 'Pick what this coupon is for, or choose “Every book”.']);
        }
        unset($data['applies']);

        return $data;
    }
}
