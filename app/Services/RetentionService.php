<?php

namespace App\Services;

use App\Models\Celebration;
use App\Models\FeedbackSubmission;
use App\Models\MessageRecipient;
use App\Models\Person;
use App\Models\RetentionPolicy;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class RetentionService
{
    /**
     * Seeds or ensures the default Nigeria Labour Act s. 75 + NDPA record-category retention schedule.
     */
    public static function seedDefaults(): void
    {
        $defaults = [
            [
                'category_key' => 'employment_wage_records',
                'category_name' => 'Statutory Employment & Wage Register',
                'legal_basis' => 'Legal Obligation',
                'statutory_reference' => 'Nigeria Labour Act, Section 75',
                'retention_days' => 1095, // 3 years
                'applies_post_exit' => true,
                'blocks_erasure_during_period' => true,
                'description' => 'Statutory record of employment particulars, dates of engagement/termination, and wage register required under Section 75 of the Labour Act.',
            ],
            [
                'category_key' => 'tax_nitf_statutory',
                'category_name' => 'Tax, PAYE & NITF Statutory Filings',
                'legal_basis' => 'Legal Obligation',
                'statutory_reference' => 'FIRS / Personal Income Tax Act / NITF',
                'retention_days' => 2190, // 6 years
                'applies_post_exit' => true,
                'blocks_erasure_during_period' => true,
                'description' => 'Tax identification, NITF compliance documents, and statutory remittance proofs.',
            ],
            [
                'category_key' => 'training_performance',
                'category_name' => 'Training Certificates & Performance Appraisals',
                'legal_basis' => 'Contract / Legitimate Interest',
                'statutory_reference' => 'NDPA Storage Limitation Principle',
                'retention_days' => 730, // 2 years
                'applies_post_exit' => true,
                'blocks_erasure_during_period' => false,
                'description' => 'Internal performance reviews and non-statutory training history. Eligible for erasure after review or upon expiry.',
            ],
            [
                'category_key' => 'feedback_welfare',
                'category_name' => 'Employee Feedback & Welfare Submissions',
                'legal_basis' => 'Legitimate Interest / Consent',
                'statutory_reference' => 'NDPA Storage Limitation Principle',
                'retention_days' => 365, // 1 year
                'applies_post_exit' => false,
                'blocks_erasure_during_period' => false,
                'description' => 'Suggestions, welfare requests, and resolved workplace feedback.',
            ],
            [
                'category_key' => 'communications_engagement',
                'category_name' => 'Announcements, Birthday Greetings & Comms Logs',
                'legal_basis' => 'Consent / Storage Limitation',
                'statutory_reference' => 'NDPA / GAID Storage Limitation (180-Day Cap)',
                'retention_days' => 180, // 180 days
                'applies_post_exit' => false,
                'blocks_erasure_during_period' => false,
                'description' => 'WhatsApp/email campaign logs, celebration drafts, and temporary engagement records.',
            ],
            [
                'category_key' => 'personal_marketing_prefs',
                'category_name' => 'Optional Profile Photo, Preferred Name & Celebration Opt-Ins',
                'legal_basis' => 'Explicit Consent',
                'statutory_reference' => 'NDPA Section 25 & 34 (Right to Withdraw Consent)',
                'retention_days' => 0, // Immediate erasure!
                'applies_post_exit' => false,
                'blocks_erasure_during_period' => false,
                'description' => 'Non-essential personal attributes (profile photo, preferred name, WhatsApp/celebration opt-in). Erased immediately upon request.',
            ],
        ];

        foreach ($defaults as $row) {
            RetentionPolicy::updateOrCreate(['category_key' => $row['category_key']], $row);
        }
    }

    /**
     * Evaluates an erasure request against category-specific retention rules rather than a blanket 3-year lock.
     */
    public function evaluateErasure(Person $person, string $recordCategory = 'all_records'): array
    {
        $policies = RetentionPolicy::where('is_active', true)->get()->keyBy('category_key');
        $hasActiveEmployment = $person->employments()
            ->whereIn('employment_status', ['active', 'probation', 'on_leave'])
            ->exists();

        $latestExitDate = $person->employments()
            ->whereNotNull('end_date')
            ->max('end_date');

        $targetKeys = $recordCategory === 'all_records'
            ? $policies->keys()->all()
            : [$recordCategory];

        $erasable = [];
        $retained = [];

        foreach ($targetKeys as $key) {
            $policy = $policies->get($key);
            if (! $policy) {
                continue;
            }

            // Categories with 0-day retention or non-blocking storage limitation are immediately erasable!
            if (! $policy->blocks_erasure_during_period || $policy->retention_days === 0) {
                $erasable[] = [
                    'key' => $key,
                    'name' => $policy->category_name,
                    'reason' => "Eligible for immediate erasure ({$policy->legal_basis} — {$policy->statutory_reference}).",
                ];

                continue;
            }

            // Statutory blocking categories (e.g., Labour Act s. 75 employment register, Tax/NITF)
            if ($hasActiveEmployment) {
                $retained[] = [
                    'key' => $key,
                    'name' => $policy->category_name,
                    'until' => null,
                    'reason' => "Retained during active employment ({$policy->statutory_reference}).",
                ];

                continue;
            }

            if ($latestExitDate) {
                $until = Carbon::parse($latestExitDate)->addDays((int) $policy->retention_days);
                if ($until->isFuture()) {
                    $retained[] = [
                        'key' => $key,
                        'name' => $policy->category_name,
                        'until' => $until->format('d M Y'),
                        'reason' => "Retained until {$until->format('d M Y')} under {$policy->statutory_reference}.",
                    ];

                    continue;
                }
            }

            $erasable[] = [
                'key' => $key,
                'name' => $policy->category_name,
                'reason' => "Statutory retention window elapsed ({$policy->statutory_reference}). Eligible for purge.",
            ];
        }

        if (empty($retained)) {
            $status = 'eligible_full_erasure';
        } elseif (! empty($erasable)) {
            $status = 'partial_erasure_available';
        } else {
            $status = 'blocked_retention';
        }

        $lines = [];
        if (! empty($erasable)) {
            $lines[] = 'ELIGIBLE FOR IMMEDIATE ERASURE: '.implode('; ', array_map(fn ($e) => "{$e['name']} ({$e['reason']})", $erasable));
        }
        if (! empty($retained)) {
            $lines[] = 'STATUTORY RETENTION APPLIES ONLY TO: '.implode('; ', array_map(fn ($r) => "{$r['name']} — {$r['reason']}", $retained));
        }

        return [
            'status' => $status,
            'erasable' => $erasable,
            'retained' => $retained,
            'summary' => implode(' | ', $lines),
        ];
    }

    /**
     * Executes category-scoped erasure (purging non-statutory data immediately while preserving strictly required Labour Act s. 75 records).
     */
    public function executeSelectiveErasure(Person $person, string $recordCategory = 'all_records'): array
    {
        $eval = $this->evaluateErasure($person, $recordCategory);
        $purgedCategories = [];

        foreach ($eval['erasable'] as $cat) {
            switch ($cat['key']) {
                case 'personal_marketing_prefs':
                    if ($person->photo_path && str_starts_with($person->photo_path, 'photos/')) {
                        Storage::disk('local')->delete($person->photo_path);
                    }
                    $person->update([
                        'photo_path' => null,
                        'preferred_name' => null,
                        'whatsapp_opt_in' => false,
                        'whatsapp_opt_out_at' => now(),
                        'email_opt_in' => false,
                        'email_opt_out_at' => now(),
                    ]);
                    $purgedCategories[] = $cat['name'];
                    break;

                case 'communications_engagement':
                    Celebration::where('person_id', $person->id)->delete();
                    MessageRecipient::where('person_id', $person->id)->update([
                        'email' => null,
                        'whatsapp_number' => null,
                    ]);
                    $purgedCategories[] = $cat['name'];
                    break;

                case 'feedback_welfare':
                    FeedbackSubmission::where('person_id', $person->id)->update([
                        'person_id' => null,
                        'is_anonymous' => true,
                    ]);
                    $purgedCategories[] = $cat['name'];
                    break;

                case 'employment_wage_records':
                    // Only reaches here if active employment ended AND s. 75 3-year period has fully elapsed
                    $person->update([
                        'first_name' => 'Anonymised',
                        'middle_name' => null,
                        'last_name' => 'Record #'.$person->id,
                        'date_of_birth' => null,
                        'birth_month' => null,
                        'birth_day' => null,
                        'personal_email' => null,
                        'work_email' => null,
                        'phone_primary' => null,
                        'whatsapp_number' => null,
                        'address' => null,
                        'emergency_contact_name' => null,
                        'emergency_contact_phone' => null,
                        'is_anonymized' => true,
                    ]);
                    $purgedCategories[] = $cat['name'];
                    break;

                case 'tax_nitf_statutory':
                    $person->update([
                        'national_id_number' => null,
                        'nitf_number' => null,
                    ]);
                    $purgedCategories[] = $cat['name'];
                    break;
            }
        }

        return [
            'evaluation' => $eval,
            'purged_categories' => $purgedCategories,
        ];
    }
}
