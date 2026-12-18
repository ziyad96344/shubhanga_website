<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The CBSE landing page's offer: coupon CBSE20, 20% off CBSE books, and the
 * setting that puts it on that page. An existing CBSE20 or an already
 * chosen coupon is left as the owner set it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        if (! DB::table('coupons')->where('code', 'CBSE20')->exists()) {
            DB::table('coupons')->insert([
                'code' => 'CBSE20',
                'type' => 'percent',
                'value' => 20,
                'min_cart_value' => 0,
                'used_count' => 0,
                'is_active' => true,
                'first_order' => false,
                'free_shipping' => false,
                'automatic' => false,
                'applies_kind' => 'board',
                'applies_to' => json_encode(['CBSE']),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $row = DB::table('settings')->where('key', 'cbse_coupon')->first();
        if (! $row) {
            DB::table('settings')->insert([
                'key' => 'cbse_coupon',
                'group' => 'cbse',
                'label' => 'Coupon shown on the CBSE page',
                'type' => 'text',
                'value' => 'CBSE20',
                'sort_order' => (int) DB::table('settings')->max('sort_order') + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } elseif (trim((string) $row->value) === '') {
            DB::table('settings')->where('key', 'cbse_coupon')->update(['value' => 'CBSE20', 'updated_at' => $now]);
        }

        Cache::forget('settings.all');
    }

    public function down(): void
    {
        // The coupon may have orders against it by now, so it is kept.
        DB::table('settings')->where('key', 'cbse_coupon')->where('value', 'CBSE20')->update(['value' => '']);
        Cache::forget('settings.all');
    }
};
