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
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('book_id')->constrained('books')->restrictOnDelete();
            $table->foreignId('fulfilled_copy_id')->nullable()->constrained('book_copies')->nullOnDelete();
            $table->dateTime('reservation_date');
            $table->dateTime('expires_at')->nullable();
            $table->string('status', 30)->default('pending');
            $table->unsignedInteger('queue_position');
            $table->timestamps();

            $table->index(['book_id', 'status', 'queue_position', 'reservation_date'], 'idx_reservations_queue');
            $table->index(['member_id', 'status'], 'idx_reservations_member_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
