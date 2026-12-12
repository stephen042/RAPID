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
        if (Schema::hasTable('email_campaigns')) {
            return;
        }

        Schema::create('email_campaigns', function (Blueprint $table) {
            $table->id();

            // The manager who created the campaign. Nullable so removing a
            // manager never removes campaign history.
            $table->foreignId('created_by')->nullable()->index();

            // recipient: every customer receives their preferred language.
            // de / en: every customer receives the selected language.
            $table->string('language_mode', 20)->default('recipient');

            // selected: only the chosen customers. all: every active customer.
            $table->string('recipient_scope', 20)->default('selected');
            $table->json('selected_recipient_ids')->nullable();

            // Localized content. Drafts may leave these empty; sending validates.
            $table->text('subject_de')->nullable();
            $table->text('subject_en')->nullable();
            $table->text('heading_de')->nullable();
            $table->text('heading_en')->nullable();
            $table->longText('body_de')->nullable();
            $table->longText('body_en')->nullable();
            $table->string('action_text_de')->nullable();
            $table->string('action_text_en')->nullable();
            $table->string('action_url', 2048)->nullable();

            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('recipient_count')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_campaigns');
    }
};
