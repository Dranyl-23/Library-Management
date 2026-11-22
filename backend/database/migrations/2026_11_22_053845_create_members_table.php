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
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('member_number', 50)->unique();
            $table->string('student_id', 50)->nullable()->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('contact_number', 30);
            $table->text('address');
            $table->string('course', 120)->nullable();
            $table->string('year_level', 50)->nullable();
            $table->string('membership_status', 30)->default('active')->index();
            $table->timestamp('registered_at')->useCurrent();
            $table->timestamps();

            $table->index(['last_name', 'first_name'], 'idx_members_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
