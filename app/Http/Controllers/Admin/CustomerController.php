<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\User;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The store has guest checkout, so a customer is everyone who has ordered
 * with the same phone number.
 */
class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::query()
            ->selectRaw('phone, MAX(name) as name, MAX(email) as email, MAX(city) as city, MAX(state) as state, COUNT(*) as orders, SUM(CASE WHEN status NOT IN (\'cancelled\', \'awaiting_payment\') THEN total - COALESCE(refunded_amount, 0) ELSE 0 END) as spent, MAX(created_at) as last_order')
            ->groupBy('phone');

        if ($request->filled('search')) {
            $term = '%'.$request->search.'%';
            $query->havingRaw('MAX(name) LIKE ? OR MAX(email) LIKE ? OR phone LIKE ?', [$term, $term, $term]);
        }

        // Website accounts, including people who signed up but have not ordered yet.
        $accounts = User::where('role', 'customer')->withCount('orders')->latest();
        if ($request->filled('search')) {
            $term = '%'.$request->search.'%';
            $accounts->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
        }

        return view('admin.customers.index', [
            'customers' => $query->orderByDesc('last_order')->paginate(25)->withQueryString(),
            'accounts' => $accounts->paginate(25, ['*'], 'accounts')->withQueryString(),
        ]);
    }

    public function account(User $user)
    {
        abort_unless($user->role === 'customer', 404);

        return view('admin.customers.account', [
            'account' => $user,
            'orders' => $user->orders()->latest()->withCount('items')->get(),
            'addresses' => $user->addresses()->get(),
            'cart' => \App\Support\Catalog::books()->whereIn('slug', array_keys($user->cart ?? [])),
        ]);
    }

    public function updateAccount(Request $request, User $user)
    {
        abort_unless($user->role === 'customer', 404);
        $request->merge(['email' => strtolower(trim((string) $request->email))]);
        $user->update($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/', Rule::unique('users', 'phone')->ignore($user->id)],
        ], ['phone.regex' => 'Enter a 10-digit mobile number.', 'unique' => 'Another account already uses this.']));

        return back()->with('success', 'Account of '.$user->name.' saved.');
    }

    /** A blocked customer is signed out and cannot sign in or order with that email. */
    public function block(User $user)
    {
        abort_unless($user->role === 'customer', 404);
        $user->update(['blocked_at' => $user->blocked_at ? null : now()]);
        if ($user->blocked_at) {
            $user->signOutEverywhere();
        }

        return back()->with('success', $user->name.' is '.($user->blocked_at ? 'blocked.' : 'allowed again.'));
    }

    public function export()
    {
        $rows = Order::query()->selectRaw('phone, MAX(name) as name, MAX(email) as email, MAX(city) as city, MAX(state) as state, COUNT(*) as orders, SUM(CASE WHEN status NOT IN (\'cancelled\', \'awaiting_payment\') THEN total - COALESCE(refunded_amount, 0) ELSE 0 END) as spent, MAX(created_at) as last_order')
            ->groupBy('phone')->orderByDesc('last_order')->get();
        $seen = $rows->pluck('email')->filter()->flip();
        $accounts = User::where('role', 'customer')->get()->reject(fn ($u) => $seen->has($u->email));
        ActivityLog::record('Customer list exported');

        return Csv::download('customers', ['Name', 'Phone', 'Email', 'City', 'State', 'Orders', 'Spent', 'Last order'], $rows->map(fn ($r) => [$r->name, $r->phone, $r->email, $r->city, $r->state, $r->orders, $r->spent, $r->last_order])
            ->concat($accounts->map(fn ($u) => [$u->name, $u->phone, $u->email, '', '', 0, 0, ''])));
    }

    public function show(string $phone)
    {
        $orders = Order::where('phone', $phone)->latest()->withCount('items')->get();
        abort_if($orders->isEmpty(), 404);

        return view('admin.customers.show', [
            'customer' => $orders->first(),
            'orders' => $orders,
            'spent' => $orders->whereNotIn('status', ['cancelled', 'awaiting_payment'])->sum(fn ($order) => $order->total - (int) $order->refunded_amount),
        ]);
    }
}
