<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
// Run: php artisan make:migration create_document_encryptions_table
public function up()
{
    Schema::create('document_encryptions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('document_id')->constrained()->onDelete('cascade');

        // Hash dokumen asli saat diupload
        $table->string('original_hash')->unique();

        // Hash setelah proses stempel/QR (Kunci Utama Verifikasi)
        $table->string('sealed_hash')->unique();

        // Algoritma yang digunakan (contoh: SHA-256)
        $table->string('algorithm')->default('sha256');

        // Metadata tambahan untuk audit
        $table->timestamp('sealed_at')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_encryptions');
    }
};
