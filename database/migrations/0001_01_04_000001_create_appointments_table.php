<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            // The staff member performing the appointment.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();

            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();

            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->enum('status', ['booked', 'confirmed', 'completed', 'cancelled', 'no_show'])->default('booked');
            $table->text('notes')->nullable();

            // Who made the booking (front desk / manager / the staff member
            // themself) — distinct from the staff member it's booked for.
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // Set once this appointment has been rung up at the POS.
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();

            $table->timestamps();

            $table->index(['user_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
