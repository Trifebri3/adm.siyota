<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_collaborators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('signer_label', 100)->nullable();
            $table->string('status', 30)->default('pending'); // pending, signed
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();

            $table->unique(['document_id', 'user_id']);
        });

        Schema::table('document_signatures', function (Blueprint $table) {
            if (!Schema::hasColumn('document_signatures', 'signed_by_user_id')) {
                $table->foreignId('signed_by_user_id')->nullable()->after('official_id')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('document_signatures', function (Blueprint $table) {
            if (Schema::hasColumn('document_signatures', 'signed_by_user_id')) {
                $table->dropConstrainedForeignId('signed_by_user_id');
            }
        });

        Schema::dropIfExists('document_collaborators');
    }
};
