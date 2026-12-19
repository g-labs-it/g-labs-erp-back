<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // One chat per customer WhatsApp number per tenant
        Schema::create('whatsapp_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->nullOnDelete();
            // The number as WhatsApp gives it (94771234567), and in the local format (0771234567)
            $table->string('wa_id', 20);
            $table->string('phone', 20);
            $table->string('contact_name', 100)->nullable();
            $table->tinyInteger('status');
            $table->string('handoff_reason', 30)->nullable();
            $table->text('handoff_summary')->nullable();
            $table->dateTime('handed_off_at')->nullable();
            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->unsignedInteger('unread_count')->default(0);
            $table->dateTime('last_message_at')->nullable();
            // WhatsApp only allows free-form replies within 24 hours of the customer's last message
            $table->dateTime('last_inbound_at')->nullable();
            // What the AI replies in this chat have used, to see the real cost
            $table->unsignedBigInteger('ai_input_tokens')->default(0);
            $table->unsignedBigInteger('ai_output_tokens')->default(0);
            $table->unsignedBigInteger('ai_cache_read_tokens')->default(0);
            $table->unsignedBigInteger('ai_cache_write_tokens')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'wa_id']);
            $table->index(['tenant_id', 'status', 'last_message_at']);
        });

        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->foreignId('whatsapp_conversation_id')
                ->constrained('whatsapp_conversations')
                ->cascadeOnDelete();
            // WhatsApp's own message ID: repeated webhooks are ignored, and delivery updates find their message
            $table->string('wa_message_id', 100)->nullable()->unique();
            $table->tinyInteger('direction');
            $table->tinyInteger('sender');
            $table->foreignId('sent_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('type', 20);
            $table->text('body')->nullable();
            // A photo or file the customer sent: WhatsApp's media ID until it is downloaded to our disk
            $table->string('media_id', 100)->nullable();
            $table->string('media_path')->nullable();
            $table->string('media_mime', 100)->nullable();
            $table->string('media_name')->nullable();
            $table->unsignedInteger('media_size')->nullable();
            $table->string('status', 20);
            $table->string('error', 500)->nullable();
            $table->timestamps();

            $table->index(['whatsapp_conversation_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('whatsapp_conversations');
    }
};
