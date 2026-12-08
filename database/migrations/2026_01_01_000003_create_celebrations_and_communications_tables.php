<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('celebrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('type', 32)->default('birthday')->index(); // birthday, work_anniversary, promotion, new_hire, retirement, recognition, achievement, farewell
            $table->date('celebration_date')->index();
            $table->unsignedSmallInteger('year')->index();
            $table->string('title');
            $table->text('message_body');
            $table->string('template_key', 48)->default('executive_classic');
            $table->json('card_config')->nullable();
            $table->string('approval_status', 24)->default('pending_approval')->index(); // draft, pending_approval, approved, rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('scheduled_for')->nullable()->index();
            $table->string('whatsapp_status', 24)->default('not_queued'); // not_queued, queued, sent, delivered, failed, not_configured, opted_out
            $table->string('email_status', 24)->default('not_queued');
            $table->json('delivery_log')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_id', 'type', 'celebration_date']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('audience_type', 24)->default('company'); // group, company, department, selected, individual
            $table->json('audience_filter')->nullable();
            $table->json('channels'); // ["email", "whatsapp"]
            $table->string('subject');
            $table->longText('body_html');
            $table->longText('body_text')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->boolean('require_acknowledgement')->default(false);
            $table->string('status', 24)->default('draft')->index(); // draft, pending_approval, approved, rejected, scheduled, sent, partially_failed, failed
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('total_recipients')->default(0);
            $table->timestamps();
        });

        Schema::create('message_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('messages')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('email')->nullable();
            $table->string('whatsapp_number', 40)->nullable();
            $table->string('email_status', 24)->default('not_applicable');
            $table->string('whatsapp_status', 24)->default('not_applicable');
            $table->text('delivery_error')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable()->index();
            $table->string('acknowledgement_token', 64)->unique();
            $table->timestamps();
            $table->index(['message_id', 'acknowledged_at']);
        });

        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('name', 120);
            $table->string('category', 32)->default('UTILITY'); // UTILITY, MARKETING, AUTHENTICATION
            $table->string('language', 16)->default('en');
            $table->text('body_preview');
            $table->string('meta_status', 24)->default('not_submitted'); // not_submitted, pending, approved, rejected
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('title');
            $table->string('category', 32)->default('meeting')->index(); // meeting, training, holiday, celebration, management, other
            $table->timestamp('start_at')->index();
            $table->timestamp('end_at')->nullable();
            $table->boolean('all_day')->default(false);
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
        Schema::dropIfExists('whatsapp_templates');
        Schema::dropIfExists('message_recipients');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('celebrations');
    }
};
