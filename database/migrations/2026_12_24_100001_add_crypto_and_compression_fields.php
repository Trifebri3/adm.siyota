<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            if (!Schema::hasColumn('documents', 'total_pages')) {
                $table->unsignedInteger('total_pages')->default(1)->after('qr_size');
            }
            if (!Schema::hasColumn('documents', 'original_size_bytes')) {
                $table->unsignedBigInteger('original_size_bytes')->nullable()->after('total_pages');
            }
            if (!Schema::hasColumn('documents', 'compressed_size_bytes')) {
                $table->unsignedBigInteger('compressed_size_bytes')->nullable()->after('original_size_bytes');
            }
            if (!Schema::hasColumn('documents', 'chain_root_hash')) {
                $table->string('chain_root_hash', 128)->nullable()->after('hash_final');
            }
            if (!Schema::hasColumn('documents', 'ed25519_signature')) {
                $table->text('ed25519_signature')->nullable()->after('chain_root_hash');
            }
        });

        Schema::table('document_encryptions', function (Blueprint $table) {
            if (!Schema::hasColumn('document_encryptions', 'total_pages')) {
                $table->unsignedInteger('total_pages')->default(1)->after('algorithm');
            }
            if (!Schema::hasColumn('document_encryptions', 'page_hashes')) {
                $table->json('page_hashes')->nullable()->after('total_pages');
            }
            if (!Schema::hasColumn('document_encryptions', 'page_lock_keys')) {
                $table->json('page_lock_keys')->nullable()->after('page_hashes');
            }
            if (!Schema::hasColumn('document_encryptions', 'chain_root_hash')) {
                $table->string('chain_root_hash', 128)->nullable()->after('page_lock_keys');
            }
            if (!Schema::hasColumn('document_encryptions', 'ed25519_signature')) {
                $table->text('ed25519_signature')->nullable()->after('chain_root_hash');
            }
            if (!Schema::hasColumn('document_encryptions', 'public_key_fingerprint')) {
                $table->string('public_key_fingerprint', 64)->nullable()->after('ed25519_signature');
            }
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $cols = array_filter([
                'total_pages',
                'original_size_bytes',
                'compressed_size_bytes',
                'chain_root_hash',
                'ed25519_signature',
            ], fn ($c) => Schema::hasColumn('documents', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('document_encryptions', function (Blueprint $table) {
            $cols = array_filter([
                'total_pages',
                'page_hashes',
                'page_lock_keys',
                'chain_root_hash',
                'ed25519_signature',
                'public_key_fingerprint',
            ], fn ($c) => Schema::hasColumn('document_encryptions', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
