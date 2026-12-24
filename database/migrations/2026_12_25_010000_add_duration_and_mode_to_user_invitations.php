<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_invitations', function (Blueprint $table) {
            if (!Schema::hasColumn('user_invitations', 'single_click')) {
                $table->boolean('single_click')->default(true)->after('token_hash');
            }
            if (!Schema::hasColumn('user_invitations', 'duration_minutes')) {
                $table->unsignedInteger('duration_minutes')->default(2880)->after('single_click');
            }
        });
    }

    public function down(): void
    {
        Schema::table('user_invitations', function (Blueprint $table) {
            $cols = array_filter(['single_click', 'duration_minutes'], fn ($c) => Schema::hasColumn('user_invitations', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
