<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_intents', function (Blueprint $table): void {
            $table->dropUnique(['idempotency_key']);
            $table->unique(['fine_id', 'idempotency_key'], 'uq_payment_intents_fine_idempotency');

            $table->dropForeign(['fine_id']);
            $table->dropForeign(['member_id']);
            $table->foreign('fine_id')->references('id')->on('fines')->restrictOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->restrictOnDelete();
        });

        Schema::table('purchase_requests', function (Blueprint $table): void {
            $table->dropForeign(['requested_by_user_id']);
            $table->foreign('requested_by_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->index(['status'], 'idx_book_copies_status');
        });

        Schema::table('borrowings', function (Blueprint $table): void {
            $table->index(['borrow_date'], 'idx_borrowings_borrow_date');
        });

        Schema::table('fines', function (Blueprint $table): void {
            $table->index(['status'], 'idx_fines_status');
            $table->index(['assessed_at'], 'idx_fines_assessed_at');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->index(['status', 'paid_at'], 'idx_payments_status_paid_at');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->index(['status', 'expires_at'], 'idx_reservations_status_expires_at');
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->index(['created_at'], 'idx_audit_logs_created_at');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex('idx_audit_logs_created_at');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropIndex('idx_reservations_status_expires_at');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('idx_payments_status_paid_at');
        });

        Schema::table('fines', function (Blueprint $table): void {
            $table->dropIndex('idx_fines_assessed_at');
            $table->dropIndex('idx_fines_status');
        });

        Schema::table('borrowings', function (Blueprint $table): void {
            $table->dropIndex('idx_borrowings_borrow_date');
        });

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->dropIndex('idx_book_copies_status');
        });

        Schema::table('purchase_requests', function (Blueprint $table): void {
            $table->dropForeign(['requested_by_user_id']);
            $table->foreign('requested_by_user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('payment_intents', function (Blueprint $table): void {
            $table->dropForeign(['member_id']);
            $table->dropForeign(['fine_id']);
            $table->foreign('fine_id')->references('id')->on('fines')->cascadeOnDelete();
            $table->foreign('member_id')->references('id')->on('members')->cascadeOnDelete();

            $table->dropUnique('uq_payment_intents_fine_idempotency');
            $table->unique('idempotency_key');
        });
    }
};
