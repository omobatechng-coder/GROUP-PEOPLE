<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\BreachIncident;
use App\Models\CalendarEvent;
use App\Models\Celebration;
use App\Models\Company;
use App\Models\DataSubjectRequest;
use App\Models\DirectMessage;
use App\Models\Document;
use App\Models\Employment;
use App\Models\EmploymentMovement;
use App\Models\FeedbackSubmission;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\Message;
use App\Models\OffboardingCase;
use App\Models\OnboardingTask;
use App\Models\PerformanceReview;
use App\Models\Person;
use App\Models\ProfileChangeRequest;
use App\Models\Recognition;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Services\BackupService;
use App\Services\RetentionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PurgeDemoDataCommand extends Command
{
    protected $signature = 'teamhub:purge-demo
                            {--dry-run : Inspect demo records that would be removed without modifying the database}
                            {--force : Execute backup + safe removal of demonstration records only}';

    protected $description = 'Safely back up the database, identify demonstration records, and remove ONLY fictional demo staff/accounts while preserving genuine staff, companies, and settings';

    public function handle(BackupService $backups): int
    {
        // Step 1: Identify strictly demo records (never blindly truncating genuine production tables)
        $demoPersonIds = Person::where('is_demo', true)
            ->orWhere('work_email', 'like', '%@teamhub.ng')
            ->orWhere('work_email', 'like', '%-demo.ng')
            ->orWhere('personal_email', 'like', '%-demo.ng')
            ->pluck('id')
            ->all();

        $genuinePersonCount = Person::whereNotIn('id', $demoPersonIds)->count();

        $demoUserIds = User::whereIn('person_id', $demoPersonIds)
            ->orWhere('email', 'like', '%@teamhub.ng')
            ->orWhere('email', 'like', '%-demo.ng')
            ->pluck('id')
            ->all();

        $genuineUserCount = User::whereNotIn('id', $demoUserIds)->count();

        $this->info('--- TEAMHUB Safe Demo Cleanup Audit ---');
        $this->line('Demo staff identified for removal: '.count($demoPersonIds));
        $this->line('Demo login accounts identified for removal: '.count($demoUserIds));
        $this->line("Genuine staff preserved (untouched): {$genuinePersonCount}");
        $this->line("Genuine login accounts preserved (untouched): {$genuineUserCount}");

        if ($this->option('dry-run')) {
            $this->info('Dry run complete. No database changes were made.');

            return self::SUCCESS;
        }

        if (! $this->option('force')) {
            $this->error('Add --force to create a backup and remove the identified demonstration records.');

            return self::FAILURE;
        }

        // Step 2: Mandatory pre-cleanup backup
        $bk = $backups->runBackup(null);
        if ($bk->status !== 'completed') {
            $this->error("Aborting cleanup: pre-cleanup backup failed ({$bk->notes}).");

            return self::FAILURE;
        }
        $this->info("Pre-cleanup backup created: {$bk->filename} ({$bk->file_size} bytes)");

        // Step 3: Remove ONLY demonstration records & dependent records cleanly
        DB::transaction(function () use ($demoPersonIds, $demoUserIds) {
            if (! empty($demoPersonIds)) {
                $empIds = Employment::whereIn('person_id', $demoPersonIds)->pluck('id')->all();

                OnboardingTask::whereIn('employment_id', $empIds)->delete();
                OffboardingCase::whereIn('person_id', $demoPersonIds)->delete();
                LeaveRequest::whereIn('person_id', $demoPersonIds)->delete();
                LeaveBalance::whereIn('person_id', $demoPersonIds)->delete();
                TrainingRecord::whereIn('person_id', $demoPersonIds)->delete();
                PerformanceReview::whereIn('person_id', $demoPersonIds)->delete();
                Recognition::whereIn('person_id', $demoPersonIds)->delete();
                Celebration::whereIn('person_id', $demoPersonIds)->delete();
                DirectMessage::whereIn('person_id', $demoPersonIds)->delete();
                FeedbackSubmission::whereIn('person_id', $demoPersonIds)
                    ->orWhere('subject', 'Confidential WorkplaceErgonomics & Cold-Room Jacket Replacement')
                    ->delete();
                ProfileChangeRequest::whereIn('person_id', $demoPersonIds)->delete();
                DataSubjectRequest::whereIn('person_id', $demoPersonIds)->delete();
                EmploymentMovement::whereIn('person_id', $demoPersonIds)->delete();

                // Remove private files uploaded strictly for demo people
                $demoDocs = Document::whereIn('person_id', $demoPersonIds)->get();
                foreach ($demoDocs as $doc) {
                    if ($doc->file_path) {
                        Storage::disk('local')->delete($doc->file_path);
                    }
                    $doc->delete();
                }

                Employment::whereIn('person_id', $demoPersonIds)->delete();
                Person::whereIn('id', $demoPersonIds)->delete();
            }

            if (! empty($demoUserIds)) {
                Message::whereIn('sender_id', $demoUserIds)->delete();
                CalendarEvent::whereIn('created_by', $demoUserIds)->delete();
                BreachIncident::where('title', 'like', 'DEMO%')->orWhereIn('reported_by', $demoUserIds)->delete();
                AuditLog::whereIn('user_id', $demoUserIds)->delete();
                User::whereIn('id', $demoUserIds)->delete();
            }

            if (Person::count() === 0) {
                DB::table('performance_cycles')
                    ->where('name', '2026 Annual Group Performance Appraisal')
                    ->delete();
                FeedbackSubmission::where('subject', 'Confidential WorkplaceErgonomics & Cold-Room Jacket Replacement')->delete();
            }

            // Clean demo markers from the 3 genuine companies without deleting them
            Company::whereIn('code', ['STI', 'MCN', 'WLG'])->update([
                'is_demo' => false,
            ]);
            Company::where('registration_number', 'like', '%(DEMO)%')->update([
                'registration_number' => null,
                'email' => null,
                'phone' => null,
                'address' => null,
                'admin_name' => null,
                'communication_sender_email' => null,
            ]);

            RetentionService::seedDefaults();

            AuditLog::create([
                'action' => 'system.demo_cleanup',
                'entity_type' => 'System',
                'description' => 'Safely removed '.count($demoPersonIds).' demo staff record(s) and '.count($demoUserIds).' demo account(s) after automated backup.',
                'ip_address' => '127.0.0.1',
                'created_at' => now(),
            ]);
        });

        $this->info('Verification: remaining demo staff = '.Person::where('is_demo', true)->count().', total users = '.User::count().', preserved companies = '.Company::count());

        return self::SUCCESS;
    }
}
