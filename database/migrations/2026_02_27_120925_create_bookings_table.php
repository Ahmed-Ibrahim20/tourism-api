<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('trip_id')->constrained()->onDelete('cascade');
            $table->foreignId('transportation_id')->constrained()->onDelete('cascade');
            $table->string('travel_class');
            $table->integer('seats_booked');
            $table->decimal('price_total', 10, 2);
            $table->decimal('wallet_discount_used', 10, 2);
            $table->decimal('final_paid', 10, 2);
            $table->enum('status', ['Pending', 'Confirmed', 'Cancelled', 'Completed'])->default('pending');
            $table->date('booking_date');
            $table->date('travel_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
