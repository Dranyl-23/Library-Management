<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        Schema::create('borrowings', function (Blueprint $table) use ($driver) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('copy_id')->constrained('book_copies')->restrictOnDelete();
            $table->foreignId('borrowed_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('borrow_date');
            $table->dateTime('due_date');
            $table->string('status', 30)->default('active');
            $table->unsignedTinyInteger('renewed_count')->default(0);

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $table->unsignedBigInteger('active_copy_id')
                    ->virtualAs("CASE WHEN status IN ('active', 'overdue') THEN copy_id ELSE NULL END")
                    ->unique('uq_borrowings_active_copy');
            }

            $table->timestamps();

            $table->index(['member_id', 'status'], 'idx_borrowings_member_status');
            $table->index(['copy_id', 'status'], 'idx_borrowings_copy_status');
            $table->index(['status', 'due_date'], 'idx_borrowings_due_status');
        });

        if ($driver === 'sqlite') {
            DB::statement("CREATE UNIQUE INDEX uq_borrowings_active_copy ON borrowings (copy_id) WHERE status IN ('active', 'overdue')");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('borrowings');
    }
};
