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
        Schema::create('seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->onDelete('cascade');
            $table->foreignId('seating_section_id')->constrained('seating_sections')->onDelete('cascade');
            $table->string('row_label', 10);
            $table->unsignedInteger('seat_number');
            $table->integer('coord_x')->default(0);
            $table->integer('coord_y')->default(0);
            $table->enum('status', ['available', 'locked', 'booked', 'blocked'])->default('available');
            $table->dateTime('locked_until')->nullable();
            $table->foreignId('locked_by_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            // Unique physical seat per event section
            $table->unique(['event_id', 'seating_section_id', 'row_label', 'seat_number'], 'seats_event_section_row_number_unique');

            // Strategic index for fast real-time availability checks and lock releases
            $table->index(['event_id', 'status', 'locked_until'], 'seats_availability_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seats');
    }
};
