<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A random, unguessable token given only to appointments booked through
     * the public self-booking page — it's how an anonymous customer can
     * later view or cancel their own booking via a link, without an
     * account or login. Staff-created appointments never get one.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->uuid('public_token')->nullable()->unique()->after('sale_id');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('public_token');
        });
    }
};
