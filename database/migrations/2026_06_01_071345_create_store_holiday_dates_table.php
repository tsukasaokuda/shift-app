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
        Schema::create('store_holiday_dates', function (Blueprint $table) {
            $table->id();

            $table->date('holiday_date');

            $table->enum('shift_type', [
                'lunch',
                'dinner',
            ]);

            $table->timestamps();

            $table->unique([
                'holiday_date',
                'shift_type'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_holiday_dates');
    }
};
