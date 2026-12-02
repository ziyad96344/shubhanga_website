<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer accounts: phone and saved cart on users, an address book,
 * a wishlist, orders linked to the account that placed them, and the
 * payment fields needed for webhooks and refunds.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 15)->nullable()->after('email')->index();
            $table->json('cart')->nullable()->after('role');
            $table->timestamp('last_login_at')->nullable();
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 30)->default('Home');   // Home | Work | School | Other
            $table->string('name', 120);
            $table->string('phone', 15);
            $table->string('address_line1', 200);
            $table->string('address_line2', 200)->nullable();
            $table->string('city', 80);
            $table->string('state', 80);
            $table->string('pincode', 10);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            $table->timestamps();
            $table->unique(['user_id', 'slug']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 200)->nullable();
            $table->string('razorpay_refund_id')->nullable();
            $table->unsignedInteger('refunded_amount')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['paid_at', 'cancelled_at', 'cancel_reason', 'razorpay_refund_id', 'refunded_amount']);
        });
        Schema::dropIfExists('wishlist_items');
        Schema::dropIfExists('addresses');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'cart', 'last_login_at']);
        });
    }
};
