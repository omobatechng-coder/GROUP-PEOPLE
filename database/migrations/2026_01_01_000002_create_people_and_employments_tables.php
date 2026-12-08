<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->string('staff_reference', 32)->unique();
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('last_name', 80);
            $table->string('preferred_name', 80)->nullable();
            $table->string('gender', 24)->nullable();
            $table->date('date_of_birth')->nullable()->index();
            $table->unsignedTinyInteger('birth_month')->nullable()->index();
            $table->unsignedTinyInteger('birth_day')->nullable()->index();
            $table->string('marital_status', 32)->nullable();
            $table->string('nationality', 64)->default('Nigerian');
            $table->string('state_of_origin', 64)->nullable();
            $table->text('national_id_number')->nullable(); // encrypted via model cast
            $table->text('nitf_number')->nullable(); // encrypted via model cast
            $table->string('photo_path')->nullable();
            $table->string('personal_email')->nullable();
            $table->string('work_email')->nullable()->index();
            $table->string('phone_primary', 40)->nullable()->index();
            $table->string('phone_secondary', 40)->nullable();
            $table->string('whatsapp_number', 40)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 80)->nullable();
            $table->string('state', 80)->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_relationship', 64)->nullable();
            $table->string('emergency_contact_phone', 40)->nullable();
            $table->json('qualifications')->nullable();
            $table->boolean('whatsapp_opt_in')->default(false);
            $table->timestamp('whatsapp_opt_in_at')->nullable();
            $table->timestamp('whatsapp_opt_out_at')->nullable();
            $table->boolean('email_opt_in')->default(true);
            $table->timestamp('email_opt_in_at')->nullable();
            $table->timestamp('email_opt_out_at')->nullable();
            $table->timestamp('privacy_notice_accepted_at')->nullable();
            $table->date('retention_until')->nullable()->index();
            $table->boolean('is_anonymized')->default(false);
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->index(['last_name', 'first_name']);
        });

        Schema::create('employments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('staff_id', 32)->index();
            $table->string('job_title');
            $table->string('employment_type', 24)->default('full_time'); // full_time, part_time, contract, intern
            $table->string('employment_status', 24)->default('active')->index(); // active, probation, on_leave, suspended, exited
            $table->string('work_location')->nullable();
            $table->date('start_date')->index();
            $table->date('confirmation_date')->nullable();
            $table->date('end_date')->nullable()->index();
            $table->string('exit_reason')->nullable();
            $table->foreignId('reporting_manager_id')->nullable()->constrained('people')->nullOnDelete();
            $table->boolean('is_primary')->default(true);
            $table->string('onboarding_status', 24)->default('in_progress'); // not_started, in_progress, completed
            $table->string('offboarding_status', 24)->default('none'); // none, in_progress, completed
            $table->timestamps();
            $table->unique(['company_id', 'staff_id']);
            $table->index(['company_id', 'employment_status']);
        });

        Schema::create('employment_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('employment_id')->nullable()->constrained('employments')->nullOnDelete();
            $table->foreignId('from_company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('to_company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('from_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('to_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('movement_type', 32)->index(); // hire, transfer, promotion, company_assignment, status_change, exit
            $table->string('previous_job_title')->nullable();
            $table->string('new_job_title')->nullable();
            $table->date('effective_date')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('profile_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('requested_changes');
            $table->text('reason')->nullable();
            $table->string('status', 24)->default('pending')->index(); // pending, approved, rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_change_requests');
        Schema::dropIfExists('employment_movements');
        Schema::dropIfExists('employments');
        Schema::dropIfExists('people');
    }
};
