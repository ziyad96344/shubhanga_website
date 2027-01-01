<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The Rs 2 item used once to check a real payment. Its order keeps its own copy of the name and price. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('books')->where('slug', 'payment-test-7k2m9q')->delete();
    }

    public function down(): void
    {
        // Nothing to bring back.
    }
};
