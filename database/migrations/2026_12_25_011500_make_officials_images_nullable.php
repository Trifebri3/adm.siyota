<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('officials', function (Blueprint $table) {
            if (Schema::hasColumn('officials', 'signature_img')) {
                $table->string('signature_img')->nullable()->default(null)->change();
            }
            if (Schema::hasColumn('officials', 'stamp_img')) {
                $table->string('stamp_img')->nullable()->default(null)->change();
            }
        });
    }

    public function down(): void
    {
        // Keep nullable for safety
    }
};
