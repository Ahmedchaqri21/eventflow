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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->onDelete('restrict');
            $table->foreignId('seat_id')->constrained('seats')->onDelete('restrict');
            $table->string('ticket_number', 32)->unique();
            $table->uuid('uuid')->unique();
            $table->string('hmac_signature', 64);
            $table->enum('status', ['issued', 'checked_in', 'revoked'])->default('issued')->index();
            $table->dateTime('checked_in_at')->nullable();
            $table->foreignId('checked_in_by_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->unique(['reservation_id', 'seat_id']);
            $table->index(['status', 'checked_in_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
