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
        Schema::create('fines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrowing_id')->constrained('borrowings')->restrictOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('reason', 40);
            $table->string('status', 30)->default('unpaid');
            $table->dateTime('assessed_at');
            $table->foreignId('assessed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('waiver_remarks')->nullable();
            $table->timestamps();

            $table->index(['member_id', 'status'], 'idx_fines_member_status');
            $table->index(['borrowing_id'], 'idx_fines_borrowing');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fines');
    }
};
