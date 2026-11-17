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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizer_id')->constrained('users')->onDelete('restrict');
            $table->foreignId('category_id')->constrained('categories')->onDelete('restrict');
            $table->foreignId('venue_id')->constrained('venues')->onDelete('restrict');
            $table->string('title', 200)->index();
            $table->string('slug', 220)->unique();
            $table->longText('description');
            $table->string('image_path', 255)->nullable();
            $table->dateTime('start_time')->index();
            $table->dateTime('end_time');
            $table->dateTime('doors_open_at')->nullable();
            $table->enum('status', ['draft', 'published', 'completed', 'cancelled'])->default('draft')->index();
            $table->timestamps();

            $table->index(['status', 'start_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
