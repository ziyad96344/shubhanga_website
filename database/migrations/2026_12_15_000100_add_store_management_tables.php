<?php

use App\Models\Content;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Everything the store team manages beyond books and orders: photos, combos,
 * sales, stock history, order history, returns, reviews, stock alerts, staff
 * access, the activity log, and the website's own text (pages, blog, menus,
 * FAQ, testimonials, order desks, downloads and shipping zones).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('isbn', 20)->nullable();
            $table->string('author', 160)->nullable();
            $table->string('edition', 60)->nullable();
            $table->unsignedInteger('weight')->nullable();       // grams, for shipping by weight
            $table->string('sample_pdf')->nullable();
            $table->unsignedInteger('sale_price')->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            $table->json('related')->nullable();                 // book ids picked by hand
            $table->json('bundle')->nullable();                  // book ids sold together as this combo
        });
        // The old figures were samples. From here they are worked out from approved reviews.
        DB::table('books')->update(['rating' => 0, 'reviews' => 0]);

        Schema::create('book_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->integer('change');
            $table->unsignedInteger('balance');
            $table->string('reason', 160);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedTinyInteger('rating');
            $table->text('text')->nullable();
            $table->text('reply')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | approved | hidden
            $table->timestamps();
            $table->unique(['book_id', 'user_id']);
        });

        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('email', 160);
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
            $table->unique(['book_id', 'email']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('courier', 60)->nullable();
            $table->string('tracking_url')->nullable();
            $table->boolean('by_staff')->default(false);
        });
        Schema::table('order_items', fn (Blueprint $table) => $table->json('bundle')->nullable());

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('text', 255);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('wants', 20);                          // refund | replacement
            $table->string('reason', 120);
            $table->text('details')->nullable();
            $table->json('items');                                // order item id => quantity
            $table->string('status', 20)->default('requested')->index(); // requested | approved | rejected | received
            $table->string('note', 500)->nullable();              // shown to the customer
            $table->unsignedInteger('refunded')->default(0);
            $table->timestamps();
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->timestamp('starts_at')->nullable();
            $table->unsignedInteger('max_discount')->nullable();
            $table->unsignedInteger('per_customer')->nullable();
            $table->boolean('first_order')->default(false);
            $table->boolean('free_shipping')->default(false);
            $table->boolean('automatic')->default(false);
            $table->string('applies_kind', 20)->nullable();       // a category kind, or "books"
            $table->json('applies_to')->nullable();               // category names or book ids
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('permissions')->nullable();
            $table->timestamp('blocked_at')->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_codes')->nullable();
            $table->timestamp('cart_updated_at')->nullable();
            $table->timestamp('cart_reminded_at')->nullable();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('text', 500);
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20)->index();
            $table->string('slug', 150)->nullable();
            $table->string('title', 200);
            $table->json('data')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['kind', 'slug']);
        });

        $order = 0;
        foreach (Content::defaults() as $kind => $rows) {
            foreach ($rows as $row) {
                DB::table('contents')->insert([
                    'kind' => $kind, 'slug' => $row['slug'] ?? null, 'title' => $row['title'],
                    'data' => json_encode(array_diff_key($row, ['slug' => 1, 'title' => 1]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'is_active' => true, 'sort_order' => ++$order, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (['contents', 'activity_logs', 'order_returns', 'order_events', 'stock_alerts', 'reviews', 'stock_movements', 'book_images'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['permissions', 'blocked_at', 'two_factor_secret', 'two_factor_codes', 'cart_updated_at', 'cart_reminded_at']));
        Schema::table('coupons', fn (Blueprint $t) => $t->dropColumn(['starts_at', 'max_discount', 'per_customer', 'first_order', 'free_shipping', 'automatic', 'applies_kind', 'applies_to']));
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('bundle'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['courier', 'tracking_url', 'by_staff']));
        Schema::table('books', fn (Blueprint $t) => $t->dropColumn(['isbn', 'author', 'edition', 'weight', 'sample_pdf', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'related', 'bundle']));
    }
};
