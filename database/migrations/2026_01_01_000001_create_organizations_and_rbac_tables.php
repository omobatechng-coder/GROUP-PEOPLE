<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->string('short_name', 60);
            $table->string('legal_name');
            $table->string('registration_number', 64)->nullable();
            $table->text('address')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('primary_color', 20)->default('#1B365D');
            $table->string('secondary_color', 20)->default('#2563EB');
            $table->string('admin_name')->nullable();
            $table->string('communication_sender_name')->nullable();
            $table->string('communication_sender_email')->nullable();
            $table->string('whatsapp_phone_number_id')->nullable();
            $table->json('settings')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 24)->nullable();
            $table->string('head_name')->nullable();
            $table->string('location')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->unique(['company_id', 'name']);
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name');
            $table->string('scope_level', 24)->default('company'); // group, company, department, self
            $table->text('description')->nullable();
            $table->json('permissions')->nullable();
            $table->boolean('requires_mfa')->default(false);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('person_id')->nullable()->after('id')->index();
            $table->string('status', 24)->default('active')->after('password')->index(); // active, invited, suspended, deactivated
            $table->string('invitation_token', 100)->nullable()->unique()->after('status');
            $table->timestamp('invitation_expires_at')->nullable()->after('invitation_token');
            $table->boolean('mfa_enabled')->default(false)->after('invitation_expires_at');
            $table->text('mfa_secret')->nullable()->after('mfa_enabled');
            $table->timestamp('mfa_confirmed_at')->nullable()->after('mfa_secret');
            $table->timestamp('last_login_at')->nullable()->after('mfa_confirmed_at');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->unsignedInteger('session_timeout_minutes')->default(60)->after('last_login_ip');
        });

        Schema::create('user_role_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->json('custom_permissions')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'company_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_role_assignments');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'person_id', 'status', 'invitation_token', 'invitation_expires_at',
                'mfa_enabled', 'mfa_secret', 'mfa_confirmed_at',
                'last_login_at', 'last_login_ip', 'session_timeout_minutes',
            ]);
        });
        Schema::dropIfExists('roles');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('companies');
    }
};
