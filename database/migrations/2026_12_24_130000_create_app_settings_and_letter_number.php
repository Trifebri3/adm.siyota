<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('documents', function (Blueprint $table) {
            if (!Schema::hasColumn('documents', 'letter_number')) {
                $table->string('letter_number', 120)->nullable()->after('title');
            }
            if (!Schema::hasColumn('documents', 'recipient')) {
                $table->string('recipient', 255)->nullable()->after('letter_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $cols = array_filter(['letter_number', 'recipient'], fn ($c) => Schema::hasColumn('documents', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('app_settings');
    }
};
