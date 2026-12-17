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
            $table->string('customer_name', 100);
            $table->string('customer_email', 254);
            $table->string('customer_phone', 16);
            $table->string('event_slug', 80);
            $table->string('event_title');
            $table->string('event_date', 100);
            $table->string('venue');
            $table->string('ticket_type', 20);
            $table->unsignedSmallInteger('quantity');
            $table->bigInteger('unit_price');
            $table->bigInteger('total_price');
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
