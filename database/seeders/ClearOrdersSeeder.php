<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Catalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Wipes shop activity so the site starts clean, for example after testing
 * and before going live:
 *   - all orders and their items (stock taken by them is put back)
 *   - all enquiries
 *   - all customer accounts with their addresses, wishlists and sessions
 *   - coupon use counts go back to 0
 *
 * Books, settings, coupons themselves and admin accounts stay.
 *
 *   php artisan db:seed --class=ClearOrdersSeeder
 *   php artisan db:seed --class=ClearOrdersSeeder --force   (on the live server)
 *   php artisan db:seed --class=ClearOrdersSeeder --force --no-interaction
 *       (no question asked: for hosting-panel web terminals that cannot answer one)
 */
class ClearOrdersSeeder extends Seeder
{
    public function run(): void
    {
        $orders = DB::table('orders')->count();
        $customers = User::where('role', '!=', 'admin')->count();
        $enquiries = DB::table('enquiries')->count();

        if ($this->command && ! app()->runningUnitTests()) {
            $this->command->warn("This permanently deletes {$orders} orders, {$customers} customer accounts and {$enquiries} enquiries. It cannot be undone.");
            // Web terminals in hosting panels cannot answer a question, so --no-interaction (-n) counts as the yes.
            if (! $this->command->option('no-interaction') && ! $this->command->confirm('Delete them?', false)) {
                $this->command->info('Nothing was deleted.');

                return;
            }
        }

        DB::transaction(function () {
            // Put back the stock and sales count from orders that still hold it (cancelled ones already gave it back).
            $held = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.status', '!=', 'cancelled')
                ->groupBy('order_items.slug')
                ->selectRaw('order_items.slug, SUM(order_items.qty) as qty')
                ->pluck('qty', 'slug');

            foreach ($held as $slug => $qty) {
                DB::table('books')->where('slug', $slug)->update([
                    'stock' => DB::raw('stock + '.(int) $qty),
                    'sold_count' => DB::raw('CASE WHEN sold_count > '.(int) $qty.' THEN sold_count - '.(int) $qty.' ELSE 0 END'),
                ]);
            }

            DB::table('order_items')->delete();
            DB::table('orders')->delete();
            DB::table('enquiries')->delete();

            $customerIds = User::where('role', '!=', 'admin')->pluck('id');
            $emails = User::whereIn('id', $customerIds)->pluck('email');
            DB::table('addresses')->whereIn('user_id', $customerIds)->delete();
            DB::table('wishlist_items')->whereIn('user_id', $customerIds)->delete();
            DB::table('password_reset_tokens')->whereIn('email', $emails)->delete();
            DB::table('sessions')->whereIn('user_id', $customerIds)->delete();
            User::whereIn('id', $customerIds)->delete();

            DB::table('coupons')->update(['used_count' => 0]);
        });

        Catalog::flush();

        $this->command?->info('Done. Orders, enquiries and customer accounts are cleared. Books, settings and admin accounts are kept.');
    }
}
