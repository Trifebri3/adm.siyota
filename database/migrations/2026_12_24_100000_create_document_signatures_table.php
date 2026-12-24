<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_signatures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->onDelete('cascade');
            $table->foreignId('official_id')->constrained()->onDelete('cascade');
            $table->string('signer_label', 100)->nullable();
            $table->unsignedInteger('page_number')->default(1);
            $table->float('pos_x')->default(20);
            $table->float('pos_y')->default(20);
            $table->float('qr_size')->default(35);
            $table->uuid('signature_uuid')->unique();
            $table->text('eternal_qr_payload')->nullable();
            $table->text('ed25519_signature')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();

            $table->index(['document_id', 'page_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_signatures');
    }
};
