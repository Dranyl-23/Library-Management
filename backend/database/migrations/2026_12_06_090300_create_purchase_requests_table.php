<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('title', 255);
            $table->string('author', 255)->nullable();
            $table->string('isbn', 20)->nullable();
            $table->string('publisher', 255)->nullable();
            $table->unsignedSmallInteger('publication_year')->nullable();
            $table->decimal('estimated_price', 10, 2)->nullable();
            $table->text('justification')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('created_book_id')->nullable()->constrained('books')->nullOnDelete();
            $table->timestamps();

            $table->index(['requested_by_user_id', 'status'], 'idx_purchase_requests_user_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_requests');
    }
};
