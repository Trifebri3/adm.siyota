<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('documents')) {
            Schema::create('documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('official_id')->constrained('officials')->onDelete('cascade');
                $table->string('title');
                $table->string('doc_type')->default('Surat Resmi');
                $table->string('original_file_path');
                $table->string('signed_file_path')->nullable();
                $table->string('checksum', 128)->nullable();
                $table->string('hash_final', 128)->nullable();
                $table->string('verification_token', 64)->unique();
                $table->integer('pos_x')->default(20);
                $table->integer('pos_y')->default(20);
                $table->string('watermark_text')->nullable();
                $table->enum('status', ['pending', 'signed', 'ultra_secret'])->default('pending');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
