<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_change_logs', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('shift_slot_id')->nullable();
            $table->unsignedBigInteger('changed_by');

            $table->date('work_date');
            $table->string('shift_type', 20);
            $table->string('change_type', 30);

            $table->json('before_data');
            $table->json('after_data');

            $table->text('reason')->nullable();

            $table->boolean('unavailable_consent')->default(false);
            $table->boolean('notify_line')->default(true);

            $table->timestamps();

            $table->index(['work_date', 'shift_type']);
            $table->index('shift_slot_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_change_logs');
    }
};