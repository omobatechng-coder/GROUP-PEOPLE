<?php

namespace App\Services;

use App\Models\Celebration;
use App\Models\Person;
use Carbon\Carbon;

class BirthdayService
{
    /**
     * Generates draft birthday celebration records for upcoming birthdays within $daysAhead.
     * Enforces central Person identity (no duplicate birthday drafts for multi-company staff)
     * and sets approval_status = 'pending_approval' so nothing ever sends without management approval.
     */
    public function generateUpcomingDrafts(int $daysAhead = 30): int
    {
        $created = 0;
        $today = Carbon::today();
        $year = (int) $today->format('Y');

        $people = Person::whereNotNull('birth_month')
            ->whereNotNull('birth_day')
            ->where('is_anonymized', false)
            ->whereHas('employments', fn ($q) => $q->whereIn('employment_status', ['active', 'probation', 'on_leave']))
            ->with(['primaryEmployment.company'])
            ->get();

        foreach ($people as $person) {
            $primary = $person->primaryEmployment;
            if (! $primary || ! $primary->company) {
                continue;
            }

            $bday = Carbon::create($year, $person->birth_month, min($person->birth_day, 28));
            if ($bday->lt($today)) {
                $bday = $bday->addYear();
            }

            if ($bday->diffInDays($today, false) < -$daysAhead) {
                continue;
            }

            $targetYear = (int) $bday->format('Y');
            $exists = Celebration::where('person_id', $person->id)
                ->where('type', 'birthday')
                ->where('year', $targetYear)
                ->exists();

            if ($exists) {
                continue;
            }

            $company = $primary->company;
            $firstName = $person->preferred_name ?: $person->first_name;

            Celebration::create([
                'person_id' => $person->id,
                'company_id' => $company->id,
                'type' => 'birthday',
                'celebration_date' => $bday->toDateString(),
                'year' => $targetYear,
                'title' => "Happy Birthday, {$firstName}!",
                'message_body' => "Dear {$firstName},\n\nOn behalf of Management and the entire {$company->name} team, we wish you a wonderful birthday filled with good health, joy, and continued success. Thank you for your valuable contribution to our shared excellence.\n\nWarm regards,\nManagement, {$company->name}",
                'template_key' => 'executive_classic',
                'card_config' => [
                    'sign_off' => "Management, {$company->name}",
                    'show_logo' => true,
                    'show_photo' => true,
                ],
                'approval_status' => 'pending_approval',
                'scheduled_for' => $bday->copy()->setTime(8, 0),
                'whatsapp_status' => $person->whatsapp_opt_in ? 'not_queued' : 'opted_out',
                'email_status' => $person->email_opt_in ? 'not_queued' : 'opted_out',
            ]);

            $created++;
        }

        return $created;
    }

    /**
     * Dispatches an approved celebration through configured channels.
     * Strictly blocks unapproved celebrations.
     */
    public function dispatchApproved(Celebration $celebration): array
    {
        if ($celebration->approval_status !== 'approved') {
            return [
                'ok' => false,
                'message' => 'Celebration cannot be sent because it has not been approved by management.',
            ];
        }

        $person = $celebration->person;
        $company = $celebration->company;
        $wa = app(WhatsAppCloudService::class);
        $mail = app(TransactionalEmailService::class);

        $log = $celebration->delivery_log ?? [];

        $waCfg = $wa->config();
        $waDirectUrl = null;

        // WhatsApp delivery check
        if (! $person->whatsapp_opt_in || empty($person->whatsapp_number)) {
            $celebration->whatsapp_status = 'opted_out';
            $log[] = ['at' => now()->toIso8601String(), 'channel' => 'whatsapp', 'status' => 'opted_out', 'detail' => 'Recipient has not opted in or has no WhatsApp number.'];
        } elseif ($waCfg['is_direct_app']) {
            $waDirectUrl = $wa->buildDirectLink($person->whatsapp_number, $celebration->message_body);
            $celebration->whatsapp_status = $waDirectUrl ? 'ready' : 'failed';
            $log[] = ['at' => now()->toIso8601String(), 'channel' => 'whatsapp', 'status' => $celebration->whatsapp_status, 'detail' => $waDirectUrl ? 'Ready to open directly in WhatsApp on your phone or laptop.' : 'Invalid WhatsApp phone number.'];
        } else {
            $waRes = $wa->sendTextOrTemplate(
                $person->whatsapp_number,
                $celebration->message_body."\n\nReply STOP to opt out of non-essential messages.",
                null,
                [],
                $company?->whatsapp_phone_number_id
            );
            $celebration->whatsapp_status = $waRes['status'];
            $log[] = ['at' => now()->toIso8601String(), 'channel' => 'whatsapp', 'status' => $waRes['status'], 'detail' => $waRes['error'] ?? 'Sent via Meta Cloud API'];
        }

        // Email delivery check
        $targetEmail = $person->work_email ?: $person->personal_email;
        if (! $person->email_opt_in || empty($targetEmail)) {
            $celebration->email_status = 'opted_out';
            $log[] = ['at' => now()->toIso8601String(), 'channel' => 'email', 'status' => 'opted_out', 'detail' => 'Recipient opted out or has no email address.'];
        } else {
            $html = view('emails.celebration', [
                'celebration' => $celebration,
                'person' => $person,
                'company' => $company,
            ])->render();

            $mailRes = $mail->sendHtmlEmail(
                $targetEmail,
                $celebration->title.' — '.($company?->name ?? 'TEAMHUB'),
                $html,
                $company?->communication_sender_name ?: ($company?->name ?? 'TEAMHUB'),
                $company?->communication_sender_email
            );
            $celebration->email_status = $mailRes['status'];
            $log[] = ['at' => now()->toIso8601String(), 'channel' => 'email', 'status' => $mailRes['status'], 'detail' => $mailRes['error'] ?? 'Sent via SMTP'];
        }

        $celebration->delivery_log = $log;
        $celebration->save();

        AuditService::log(
            'celebration.dispatch_attempt',
            "Attempted delivery for {$celebration->type} celebration #{$celebration->id} ({$person->full_name}). WhatsApp: {$celebration->whatsapp_status}, Email: {$celebration->email_status}",
            $celebration,
            $celebration->company_id
        );

        return [
            'ok' => true,
            'whatsapp_status' => $celebration->whatsapp_status,
            'whatsapp_direct_url' => $waDirectUrl,
            'email_status' => $celebration->email_status,
        ];
    }
}
