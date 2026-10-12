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
        // Example: Adding unique constraint to prevent duplicate transactions
        // Schema::table('transactions', function (Blueprint $table) {
        //     // Ensure one user cannot submit the same transaction token twice
        //     $table->unique(['user_id', 'transaction_token'], 'unique_user_transaction');
        // });

        // Example for Pelayanan Status (if we wanted to ensure one active doctor session per register)
        // Schema::table('pelayanan_statuses', function (Blueprint $table) {
        //     // This is just an example.
        //     // Realistically you might want unique(['nomor_register', 'status_dokter']) if that fits logic
        // });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Schema::table('transactions', function (Blueprint $table) {
        //     $table->dropUnique('unique_user_transaction');
        // });
    }
};
