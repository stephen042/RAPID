<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('users', 'email_language')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            // Nullable on purpose: existing customers keep falling back to the
            // admin default, while explicitly selected preferences are stored.
            $table->string('email_language', 5)->nullable()->default(null);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('users', 'email_language')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email_language');
        });
    }
};
