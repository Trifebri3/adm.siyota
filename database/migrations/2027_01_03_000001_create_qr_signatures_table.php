<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('qr_signatures')) {
            Schema::create('qr_signatures', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('token', 64)->unique();
                $table->string('sticker_code', 32)->unique();
                $table->string('mode', 24)->default('document'); // document | announcement
                $table->string('document_number', 120)->nullable();
                $table->string('title', 200);
                $table->string('recipient', 160)->nullable();
                $table->string('unit_name', 140)->nullable();
                $table->text('summary')->nullable();
                $table->string('signer_name', 140);
                $table->string('signer_position', 140)->nullable();
                $table->date('issued_date');
                $table->date('expires_at')->nullable();
                $table->boolean('is_secret')->default(false);
                $table->string('pin_hash')->nullable();
                $table->text('ed25519_signature');
                $table->string('public_key_fingerprint', 32);
                $table->string('status', 20)->default('active'); // active | revoked
                $table->unsignedInteger('scan_count')->default(0);
                $table->timestamp('last_scanned_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_signatures');
    }
};
