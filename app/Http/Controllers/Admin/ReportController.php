<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function sales(Request $request)
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);

        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->subDays(29)->startOfDay();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $base = fn () => Order::whereNotIn('status', ['cancelled', 'awaiting_payment'])->whereBetween('created_at', [$from, $to]);

        $count = $base()->count();
        $summary = [
            'orders' => $count,
            'revenue' => (int) $base()->sum('total') - (int) $base()->sum('refunded_amount'),
            'refunded' => (int) $base()->sum('refunded_amount'),
            'avg' => $count ? (int) round($base()->avg('total')) : 0,
            'discount' => $base()->sum('discount'),
            'cod' => $base()->where('payment_method', 'cod')->count(),
            'online' => $base()->where('payment_method', 'online')->count(),
            'books_sold' => OrderItem::whereIn('order_id', $base()->select('id'))->sum('qty'),
        ];

        $daily = $base()->selectRaw('DATE(created_at) as day, COUNT(*) as orders, SUM(total - COALESCE(refunded_amount, 0)) as revenue')
            ->groupBy('day')->orderBy('day')->get()->keyBy('day');

        // Every day of the period gets a bar (zero on days without sales), up to a year.
        if ($daily->isNotEmpty() && $from->diffInDays($to) <= 366) {
            $daily = collect(\Carbon\CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()))
                ->map(fn ($day) => $daily->get($day->format('Y-m-d')) ?? (object) ['day' => $day->format('Y-m-d'), 'orders' => 0, 'revenue' => 0]);
        }
        $daily = $daily->values();

        $topBooks = OrderItem::whereIn('order_id', $base()->select('id'))
            ->selectRaw('slug, MAX(name) as name, MAX(meta) as meta, SUM(qty) as qty, SUM(line_total) as revenue')
            ->groupBy('slug')->orderByDesc('qty')->take(10)->get();

        if ($request->query('export') === 'books') {
            $sold = OrderItem::whereIn('order_id', $base()->select('id'))->selectRaw('slug, MAX(name) as name, MAX(meta) as meta, SUM(qty) as qty, SUM(line_total) as revenue')->groupBy('slug')->orderByDesc('qty')->get();

            return \App\Support\Csv::download('books-sold', ['Book', 'Grade and board', 'Copies', 'Revenue'], $sold->map(fn ($r) => [$r->name, $r->meta, $r->qty, $r->revenue]));
        }

        return view('admin.reports.sales', [
            'summary' => $summary,
            'daily' => $daily,
            'topBooks' => $topBooks,
            'orders' => $base()->latest()->paginate(30)->withQueryString(),
            'from' => $from,
            'to' => $to,
        ]);
    }
}
