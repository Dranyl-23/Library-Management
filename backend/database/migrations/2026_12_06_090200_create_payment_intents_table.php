<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_intents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fine_id')->constrained('fines')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('driver', 40);
            $table->string('external_reference', 120)->unique();
            $table->string('idempotency_key', 120)->unique();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 10)->default('PHP');
            $table->string('status', 30)->default('pending')->index();
            $table->string('checkout_url', 500)->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['fine_id', 'status'], 'idx_payment_intents_fine_status');
            $table->index(['member_id', 'status'], 'idx_payment_intents_member_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_intents');
    }
};
