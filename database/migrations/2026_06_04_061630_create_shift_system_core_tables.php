<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('login_id', 50)->unique();
            $table->string('line_user_id')->nullable();
            $table->string('password');
            $table->enum('role', ['admin', 'staff'])->default('staff');
            $table->timestamps();
            $table->rememberToken();
        });

        Schema::create('unavailable_weekdays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->tinyInteger('weekday');
            $table->enum('shift_type', ['lunch', 'dinner']);
            $table->timestamps();

            $table->unique(['user_id', 'weekday', 'shift_type'], 'unique_user_weekday_shift');
        });

        Schema::create('unavailable_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->enum('shift_type', ['lunch', 'dinner'])->default('lunch');
            $table->timestamps();

            $table->unique(['user_id', 'date', 'shift_type'], 'unique_user_date_shift_type');
        });

        Schema::create('store_holidays', function (Blueprint $table) {
            $table->id();
            $table->tinyInteger('weekday');
            $table->enum('shift_type', ['lunch', 'dinner']);
            $table->timestamps();

            $table->unique(['weekday', 'shift_type'], 'unique_weekday_shift_type');
        });

        Schema::create('shift_slots', function (Blueprint $table) {
            $table->id();
            $table->date('work_date');
            $table->enum('shift_type', ['lunch', 'dinner']);
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('required_staff_count')->default(1);
            $table->enum('status', ['draft', 'published', 'locked'])->default('draft');
            $table->timestamps();

            $table->unique(['work_date', 'shift_type'], 'unique_work_date_shift_type');
        });

        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('shift_slot_id')->constrained('shift_slots')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('shift_slots');
        Schema::dropIfExists('store_holidays');
        Schema::dropIfExists('unavailable_dates');
        Schema::dropIfExists('unavailable_weekdays');
        Schema::dropIfExists('users');
    }
};