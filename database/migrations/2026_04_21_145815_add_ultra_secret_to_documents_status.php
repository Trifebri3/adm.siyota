<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Cara paling aman untuk mengubah ENUM di Laravel/MySQL
        DB::statement("ALTER TABLE documents MODIFY COLUMN status ENUM('pending', 'signed', 'ultra_secret') NOT NULL DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan ke kondisi semula jika di-rollback (Hati-hati: data 'ultra_secret' akan hilang/error)
        DB::statement("ALTER TABLE documents MODIFY COLUMN status ENUM('pending', 'signed') NOT NULL DEFAULT 'pending'");
    }
};
