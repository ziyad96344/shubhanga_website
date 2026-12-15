<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.reviews.index', [
            'reviews' => Review::with('book')->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))->latest()->paginate(20)->withQueryString(),
            'counts' => Review::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    /** Show or hide a review, and answer it. The customer's own words are never changed. */
    public function update(Request $request, Review $review)
    {
        $review->update($request->validate([
            'status' => ['required', Rule::in(array_keys(Review::STATUSES))],
            'reply' => ['nullable', 'string', 'max:1000'],
        ]));

        return back()->with('success', 'Review by '.$review->name.' saved: '.strtolower(Review::STATUSES[$review->status]).'.');
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return back()->with('success', 'Review by '.$review->name.' deleted.');
    }
}
