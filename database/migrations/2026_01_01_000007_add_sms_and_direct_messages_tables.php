<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->string('sms_number', 40)->nullable()->after('whatsapp_number');
            $table->boolean('sms_opt_in')->default(true)->after('whatsapp_opt_out_at');
            $table->timestamp('sms_opt_in_at')->nullable()->after('sms_opt_in');
            $table->timestamp('sms_opt_out_at')->nullable()->after('sms_opt_in_at');
        });

        Schema::create('direct_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('message_id')->nullable()->constrained('messages')->nullOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 20)->index(); // whatsapp, sms, email
            $table->boolean('is_test')->default(false)->index();
            $table->string('recipient_address', 160);
            $table->text('body');
            $table->string('template_name', 120)->nullable();
            $table->string('provider', 40)->nullable(); // meta_whatsapp, termii, custom_http, smtp
            $table->string('provider_message_id', 160)->nullable()->index();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->string('status', 24)->default('pending')->index(); // pending, submitted, sent, delivered, read, failed
            $table->text('failure_reason')->nullable();
            $table->json('provider_response')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
            $table->index(['person_id', 'created_at']);
            $table->index(['channel', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('direct_messages');
        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn(['sms_number', 'sms_opt_in', 'sms_opt_in_at', 'sms_opt_out_at']);
        });
    }
};
