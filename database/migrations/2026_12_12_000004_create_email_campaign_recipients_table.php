<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * This migration only creates a new table. No existing data is touched.
     */
    public function up(): void
    {
        if (Schema::hasTable('email_campaign_recipients')) {
            return;
        }

        Schema::create('email_campaign_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_campaign_id')
                ->constrained('email_campaigns')
                ->cascadeOnDelete();

            // Optional link to the customer. The recipient row survives if the
            // customer account is later removed or soft deleted.
            $table->foreignId('user_id')->nullable()->index();

            $table->string('email');
            $table->string('locale', 5)->default('de');
            $table->string('status', 20)->default('pending')->index();
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();

            $table->timestamps();

            // Prevent the same campaign from ever queuing an address twice.
            $table->unique(['email_campaign_id', 'email']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_campaign_recipients');
    }
};
