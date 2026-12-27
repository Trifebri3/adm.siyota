<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('original_filename');
            $table->string('file_path');
            $table->string('verification_token', 64)->unique();
            $table->string('original_hash', 128);
            $table->string('sealed_hash', 128)->index();
            $table->string('chain_root_hash', 128);
            $table->text('ed25519_signature');
            $table->string('public_key_fingerprint', 64);
            $table->text('eternal_qr_payload');
            $table->json('page_lock_keys')->nullable();
            $table->unsignedInteger('total_pages')->default(1);
            $table->unsignedBigInteger('original_size_bytes')->default(0);
            $table->unsignedBigInteger('compressed_size_bytes')->default(0);
            $table->string('compression_method', 64)->nullable();
            $table->timestamp('sealed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_attachments');
    }
};
