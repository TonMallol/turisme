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
        Schema::create('flight_one_ways', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_search_one_way_id')->constrained()->cascadeOnDelete();
            $table->enum('class', ['Y', 'C', 'F', 'W'])->nullable();
            $table->decimal('value', 10, 2);
            $table->unsignedInteger('trip_duration')->nullable();
            $table->timestamp('departure_at');
            $table->string('ticket_link', 500);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flight_one_ways');
    }
};
