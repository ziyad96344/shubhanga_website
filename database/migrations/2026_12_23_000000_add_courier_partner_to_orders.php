<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A parcel booked with Shiprocket or Delhivery. Its AWB is `tracking_number`. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('courier_provider', 20)->nullable();
            // The partner's own numbers.
            $t->string('courier_order_id', 60)->nullable();
            $t->string('courier_shipment_id', 60)->nullable();
            // The number we send them: a cancelled one can never be used again, so it counts up.
            $t->unsignedSmallInteger('courier_attempt')->default(0);
            $t->string('courier_status', 120)->nullable();
            $t->timestamp('courier_pickup_at')->nullable();
            $t->timestamp('courier_synced_at')->nullable();
            $t->timestamp('expected_delivery_at')->nullable();
            $t->index('tracking_number');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->dropIndex(['tracking_number']);
            $t->dropColumn(['courier_provider', 'courier_order_id', 'courier_shipment_id', 'courier_attempt', 'courier_status', 'courier_pickup_at', 'courier_synced_at', 'expected_delivery_at']);
        });
    }
};
