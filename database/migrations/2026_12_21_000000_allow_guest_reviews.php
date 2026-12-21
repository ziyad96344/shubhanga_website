<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reviews from people without an account, written on the CBSE page. They
 * give only a name, so user_id may be empty; `source` says where a review
 * came from, and admin approves each one before it shows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('source', 20)->default('account')->after('status'); // account | cbse
            $table->string('ip', 45)->nullable()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['source', 'ip']);
        });
    }
};
