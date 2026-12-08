<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\BreachIncident;
use App\Models\CalendarEvent;
use App\Models\Celebration;
use App\Models\Company;
use App\Models\DataSubjectRequest;
use App\Models\Document;
use App\Models\FeedbackSubmission;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\Message;
use App\Models\OffboardingCase;
use App\Models\OnboardingTask;
use App\Models\PerformanceCycle;
use App\Models\Person;
use App\Models\ProfileChangeRequest;
use App\Models\Recognition;
use App\Models\Role;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\RetentionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PurgeDemoDataCommand extends Command
{
    protected $signature = 'teamhub:purge-demo
                            {--admin-email= : Production Group Super Administrator email to create}
                            {--admin-name=Group Super Administrator : Name for the production Group Super Administrator}
                            {--admin-password= : Strong unique password (min 12 chars) for the production Super Admin}
                            {--keep-companies : Preserve the three company records (marking is_demo=false) while purging all demo staff and accounts}
                            {--force : Required confirmation flag to execute destructive demo purge}';

    protected $description = 'Safely remove all TEAMHUB demo accounts, shared demo passwords, and demo staff records prior to production go-live';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->error('Refusing to purge demo data without --force. Review options with --help.');

            return self::FAILURE;
        }

        $adminEmail = $this->option('admin-email');
        $adminPass = $this->option('admin-password');
        if ($adminEmail && (! $adminPass || strlen((string) $adminPass) < 12)) {
            $this->error('Production --admin-password must be at least 12 characters long.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($adminEmail, $adminPass) {
            // Remove all demo transactional data
            Message::query()->delete();
            Celebration::query()->delete();
            OnboardingTask::query()->delete();
            OffboardingCase::query()->delete();
            Document::query()->delete();
            LeaveRequest::query()->delete();
            LeaveBalance::query()->delete();
            TrainingRecord::query()->delete();
            PerformanceCycle::query()->delete();
            Recognition::query()->delete();
            FeedbackSubmission::query()->delete();
            CalendarEvent::query()->delete();
            ProfileChangeRequest::query()->delete();
            DataSubjectRequest::query()->delete();
            BreachIncident::query()->delete();

            // Remove all demo people and all seeded demo user accounts
            $demoPersonIds = Person::where('is_demo', true)->pluck('id');
            User::whereIn('person_id', $demoPersonIds)
                ->orWhere('email', 'like', '%@teamhub.ng')
                ->delete();
            Person::whereIn('id', $demoPersonIds)->delete();

            if ($this->option('keep-companies')) {
                Company::where('is_demo', true)->update(['is_demo' => false]);
            } else {
                Company::where('is_demo', true)->delete();
            }

            // Ensure default Labour Act s. 75 + NDPA retention policies remain present
            RetentionService::seedDefaults();

            // Provision clean production Group Super Administrator if requested
            if ($adminEmail && $adminPass) {
                $superRole = Role::where('slug', 'group_super_admin')->firstOrFail();
                $admin = User::create([
                    'name' => (string) $this->option('admin-name'),
                    'email' => $adminEmail,
                    'password' => Hash::make((string) $adminPass),
                    'status' => 'active',
                    'email_verified_at' => now(),
                    'session_timeout_minutes' => 30,
                ]);
                UserRoleAssignment::create([
                    'user_id' => $admin->id,
                    'role_id' => $superRole->id,
                    'company_id' => null,
                ]);
            }

            AuditLog::create([
                'action' => 'system.demo_purged',
                'entity_type' => 'System',
                'description' => 'Purged all demonstration accounts, shared credentials, and sample staff records for production cutover.',
                'ip_address' => '127.0.0.1',
                'created_at' => now(),
            ]);
        });

        $this->info('Demo purge completed cleanly. Set TEAMHUB_DEMO_MODE=false in .env before going live.');

        return self::SUCCESS;
    }
}
