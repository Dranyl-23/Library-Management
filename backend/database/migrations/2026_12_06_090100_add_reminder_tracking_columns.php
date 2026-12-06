<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->timestamp('due_soon_reminded_at')->nullable()->after('renewed_count');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->timestamp('expiry_reminded_at')->nullable()->after('queue_position');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn('expiry_reminded_at');
        });

        Schema::table('borrowings', function (Blueprint $table) {
            $table->dropColumn('due_soon_reminded_at');
        });
    }
};
