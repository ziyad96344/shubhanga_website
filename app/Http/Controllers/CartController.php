<?php

namespace App\Http\Controllers;

use App\Support\Cart;
use App\Support\Catalog;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show()
    {
        return view('cart.show', ['cart' => Cart::summary()]);
    }

    public function summary()
    {
        return response()->json(Cart::summary());
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'slug' => ['required', 'string'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:'.Cart::MAX_QTY],
        ]);

        $book = Catalog::find($data['slug']) ?? abort(404);
        abort_if(($book['stock'] ?? 1) <= 0, 422, 'This book is out of stock.');
        Cart::add($data['slug'], (int) ($data['qty'] ?? 1));

        return $this->respond($request);
    }

    /** "Buy now" on a book page: puts the book in the cart at the chosen quantity and goes straight to checkout. */
    public function buyNow(Request $request)
    {
        $data = $request->validate([
            'slug' => ['required', 'string'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:'.Cart::MAX_QTY],
        ]);

        $book = Catalog::find($data['slug']) ?? abort(404);
        if (($book['stock'] ?? 1) <= 0) {
            return back()->with('error', 'This book is out of stock.');
        }
        Cart::set($data['slug'], (int) ($data['qty'] ?? 1));

        return redirect()->route('checkout.show');
    }

    public function update(Request $request, string $slug)
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:0', 'max:'.Cart::MAX_QTY]]);
        Cart::set($slug, (int) $data['qty']);

        return $this->respond($request);
    }

    public function remove(Request $request, string $slug)
    {
        Cart::set($slug, 0);

        return $this->respond($request);
    }

    /** JSON for the drawer; a redirect for the no-JS cart page forms. */
    private function respond(Request $request)
    {
        return $request->expectsJson()
            ? response()->json(Cart::summary())
            : redirect()->route('cart.show');
    }
}
