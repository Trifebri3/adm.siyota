<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            // 1. Tambahkan kolom qr_size yang tadi hilang
            if (!Schema::hasColumn('documents', 'qr_size')) {
                $table->float('qr_size')->default(45)->after('pos_y');
            }

            // 2. Ubah tipe data pos_x dan pos_y dari INT ke FLOAT agar presisi
            $table->float('pos_x')->default(20)->change();
            $table->float('pos_y')->default(20)->change();
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('qr_size');
            $table->int('pos_x')->change();
            $table->int('pos_y')->change();
        });
    }
};
