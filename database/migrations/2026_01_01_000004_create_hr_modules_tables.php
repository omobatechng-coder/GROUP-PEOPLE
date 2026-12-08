<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('onboarding_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employment_id')->constrained('employments')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('title');
            $table->string('category', 40)->default('HR'); // HR, IT, Compliance, Operations, Orientation
            $table->text('description')->nullable();
            $table->string('assigned_to')->nullable();
            $table->date('due_date')->nullable()->index();
            $table->string('status', 24)->default('pending')->index(); // pending, in_progress, completed
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('offboarding_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employment_id')->constrained('employments')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->date('exit_date')->index();
            $table->string('exit_type', 32)->default('resignation'); // resignation, termination, retirement, contract_end
            $table->json('handover_tasks')->nullable();
            $table->json('document_checklist')->nullable();
            $table->json('property_checklist')->nullable();
            $table->boolean('account_deactivated')->default(false);
            $table->date('retention_until')->index(); // 3-year Nigeria Labour Act retention
            $table->string('approval_status', 24)->default('in_progress')->index(); // in_progress, pending_approval, approved
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->nullable()->constrained('people')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->string('category', 40)->default('other')->index(); // contract, id_card, certificate, policy, medical, tax_nitf, onboarding, other
            $table->string('title');
            $table->string('file_path'); // private disk storage/app/private/...
            $table->string('original_filename');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('parent_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->date('expiry_date')->nullable()->index();
            $table->unsignedInteger('renewal_reminder_days')->default(30);
            $table->boolean('is_confidential')->default(true);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('employment_id')->constrained('employments')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('leave_type', 32)->default('annual'); // annual, sick, maternity, paternity, compassionate, unpaid, study
            $table->date('start_date')->index();
            $table->date('end_date')->index();
            $table->unsignedSmallInteger('days_count');
            $table->text('reason')->nullable();
            $table->string('status', 24)->default('pending')->index(); // pending, approved, rejected, cancelled
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('leave_type', 32)->default('annual');
            $table->unsignedSmallInteger('entitled_days')->default(20);
            $table->unsignedSmallInteger('used_days')->default(0);
            $table->timestamps();
            $table->unique(['person_id', 'company_id', 'year', 'leave_type'], 'leave_bal_unique');
        });

        Schema::create('training_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('title');
            $table->string('provider')->nullable();
            $table->string('category', 48)->default('Compliance');
            $table->date('assigned_date');
            $table->date('due_date')->nullable()->index();
            $table->date('completion_date')->nullable();
            $table->date('certificate_expiry_date')->nullable()->index();
            $table->string('certificate_path')->nullable();
            $table->string('status', 24)->default('assigned')->index(); // assigned, in_progress, pending_review, completed, overdue
            $table->string('score', 32)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('performance_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 24)->default('active')->index(); // draft, active, closed
            $table->timestamps();
        });

        Schema::create('performance_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained('performance_cycles')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('employment_id')->constrained('employments')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('objectives')->nullable();
            $table->text('manager_assessment')->nullable();
            $table->decimal('rating', 3, 1)->nullable(); // 1.0 - 5.0
            $table->text('development_plan')->nullable();
            $table->string('status', 24)->default('draft')->index(); // draft, submitted, acknowledged, completed
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('recognitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('nominated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 40)->default('excellence'); // excellence, teamwork, innovation, leadership, customer_service, safety, long_service
            $table->string('title');
            $table->text('description');
            $table->date('award_date')->nullable();
            $table->string('approval_status', 24)->default('pending')->index(); // pending, approved, rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('certificate_code', 32)->unique();
            $table->timestamps();
        });

        Schema::create('feedback_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('category', 32)->default('suggestion'); // suggestion, concern, welfare, grievance
            $table->string('subject');
            $table->text('message');
            $table->boolean('is_confidential')->default(false);
            $table->boolean('is_anonymous')->default(false);
            $table->string('status', 24)->default('new')->index(); // new, under_review, resolved, closed
            $table->foreignId('assigned_reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_submissions');
        Schema::dropIfExists('recognitions');
        Schema::dropIfExists('performance_reviews');
        Schema::dropIfExists('performance_cycles');
        Schema::dropIfExists('training_records');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('offboarding_cases');
        Schema::dropIfExists('onboarding_tasks');
    }
};
