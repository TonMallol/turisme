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
        Schema::create('flight_search_one_ways', function (Blueprint $table) {
            $table->id();
            $table->string('origin', 4);
            $table->string('destination', 4);
            $table->date('depart');
            $table->timestamps();

            $table->index(['origin', 'destination', 'depart']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flight_search_one_ways');
    }
};
