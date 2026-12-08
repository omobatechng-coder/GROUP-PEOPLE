<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\DirectMessage;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\Person;
use App\Services\AuditService;
use App\Services\ReportExportService;
use App\Services\Sms\SmsManager;
use App\Services\TenantContext;
use App\Services\TransactionalEmailService;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommunicationController extends Controller
{
    public function index(Request $request, TenantContext $tenant): View
    {
        $tenant->authorizePermission('communications.view');
        $user = auth()->user();
        $tab = $request->input('tab', 'broadcasts'); // broadcasts | direct

        $query = Message::with(['company', 'sender', 'approver'])
            ->withCount([
                'recipients',
                'recipients as delivered_count' => fn ($q) => $q->whereNotNull('delivered_at'),
                'recipients as acknowledged_count' => fn ($q) => $q->whereNotNull('acknowledged_at'),
            ])
            ->latest();

        if ($user->isEmployeeOnly() && $user->person_id) {
            $query->whereHas('recipients', fn ($q) => $q->where('person_id', $user->person_id));
        } else {
            $tenant->scopeQuery($query, 'company_id', true);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($channel = $request->input('channel')) {
            $query->whereJsonContains('channels', $channel);
        }
        if ($filterCo = $request->input('company_id')) {
            $query->where('company_id', (int) $filterCo);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->where('subject', 'like', "%{$search}%");
        }

        $messages = $query->paginate(12)->withQueryString();

        // Direct / Test Message Delivery History (kept cleanly separate from group broadcasts)
        $directQuery = DirectMessage::with(['person', 'company', 'sender'])->latest();
        if ($user->isEmployeeOnly() && $user->person_id) {
            $directQuery->where('person_id', $user->person_id);
        } else {
            $tenant->scopeQuery($directQuery, 'company_id', true);
        }
        if ($channel = $request->input('channel')) {
            $directQuery->where('channel', $channel);
        }
        if ($filterCo = $request->input('company_id')) {
            $directQuery->where('company_id', (int) $filterCo);
        }
        $directMessages = $directQuery->paginate(15, ['*'], 'direct_page')->withQueryString();

        $companies = $tenant->accessibleCompanies();

        return view('communications.index', compact('messages', 'directMessages', 'companies', 'tab'));
    }

    public function create(TenantContext $tenant): View
    {
        $tenant->authorizePermission('communications.manage');

        $companies = $tenant->accessibleCompanies();
        $departments = Department::with('company')->whereIn('company_id', $companies->pluck('id'))->orderBy('name')->get();
        $people = Person::with('primaryEmployment.company')
            ->where('is_anonymized', false)
            ->whereHas('employments', function ($q) use ($companies) {
                $q->whereIn('company_id', $companies->pluck('id'))
                    ->whereIn('employment_status', ['active', 'probation', 'on_leave']);
            })
            ->orderBy('first_name')
            ->get();

        $idempotencyKey = Str::uuid()->toString();

        return view('communications.create', compact('companies', 'departments', 'people', 'idempotencyKey'));
    }

    public function audiencePreview(Request $request, TenantContext $tenant): JsonResponse
    {
        $tenant->authorizePermission('communications.manage');
        $recipients = $this->resolveRecipients(
            $request->input('audience_type', 'company'),
            $request->input('company_id') ? (int) $request->input('company_id') : null,
            $request->input('department_id') ? (int) $request->input('department_id') : null,
            (array) $request->input('person_ids', []),
            $tenant
        );

        return response()->json([
            'count' => $recipients->count(),
            'whatsapp_opted_in' => $recipients->where('whatsapp_opt_in', true)->count(),
            'sms_opted_in' => $recipients->where('sms_opt_in', true)->count(),
            'email_opted_in' => $recipients->where('email_opt_in', true)->count(),
            'sample' => $recipients->take(6)->map(fn ($p) => [
                'name' => $p->full_name,
                'company' => $p->primaryEmployment?->company?->short_name ?? 'Group',
                'phone' => $p->phone_primary,
            ])->values(),
        ]);
    }

    public function store(
        Request $request,
        TenantContext $tenant,
        WhatsAppCloudService $wa,
        SmsManager $sms,
        TransactionalEmailService $mail
    ): RedirectResponse {
        $tenant->authorizePermission('communications.manage');

        $data = $request->validate([
            'audience_type' => ['required', 'in:group,company,department,selected,individual'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'person_ids' => ['nullable', 'array'],
            'person_ids.*' => ['exists:people,id'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['in:whatsapp,sms,email'],
            'subject' => ['required', 'string', 'max:200'],
            'body_html' => ['required', 'string', 'max:15000'],
            'require_acknowledgement' => ['nullable', 'boolean'],
            'scheduled_at' => ['nullable', 'date'],
            'submit_action' => ['required', 'in:draft,submit_approval,send_now,schedule'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg,xlsx', 'max:5120'],
        ]);

        // Prevent accidental duplicate submission
        if (! empty($data['idempotency_key'])) {
            $cacheKey = 'msg_idem_'.$data['idempotency_key'];
            if (cache()->has($cacheKey)) {
                return redirect()->route('communications.index')->with('status', 'Duplicate message submission prevented.');
            }
            cache()->put($cacheKey, true, now()->addMinutes(10));
        }

        if (! empty($data['company_id'])) {
            $tenant->authorizeCompany((int) $data['company_id']);
        } elseif ($data['audience_type'] === 'group' && ! auth()->user()->isGroupScoped()) {
            abort(403, 'Only group-level administrators can broadcast group-wide announcements.');
        }

        $recipients = $this->resolveRecipients(
            $data['audience_type'],
            ! empty($data['company_id']) ? (int) $data['company_id'] : null,
            ! empty($data['department_id']) ? (int) $data['department_id'] : null,
            $data['person_ids'] ?? [],
            $tenant
        );

        if ($recipients->isEmpty()) {
            return back()->withInput()->withErrors(['audience_type' => 'No active staff matched your recipient selection. Add staff or broaden your selection first.']);
        }

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('message-attachments', 'local');
            $attachmentName = $request->file('attachment')->getClientOriginalName();
        }

        $status = match ($data['submit_action']) {
            'draft' => 'draft',
            'schedule' => ! empty($data['scheduled_at']) ? 'scheduled' : 'pending_approval',
            'send_now' => auth()->user()->hasPermission('communications.approve') ? 'sent' : 'pending_approval',
            default => 'pending_approval',
        };

        $message = Message::create([
            'company_id' => ! empty($data['company_id']) ? (int) $data['company_id'] : null,
            'sender_id' => auth()->id(),
            'audience_type' => $data['audience_type'],
            'audience_filter' => [
                'company_id' => $data['company_id'] ?? null,
                'department_id' => $data['department_id'] ?? null,
                'person_ids' => $data['person_ids'] ?? [],
            ],
            'channels' => array_values($data['channels']),
            'subject' => $data['subject'],
            'body_html' => $data['body_html'],
            'body_text' => trim(strip_tags($data['body_html'])),
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'require_acknowledgement' => $request->boolean('require_acknowledgement'),
            'status' => $status,
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'total_recipients' => $recipients->count(),
        ]);

        foreach ($recipients as $person) {
            MessageRecipient::create([
                'message_id' => $message->id,
                'person_id' => $person->id,
                'company_id' => $person->primaryEmployment?->company_id,
                'email' => $person->work_email ?: $person->personal_email,
                'whatsapp_number' => $person->whatsapp_number ?: $person->phone_primary,
                'email_status' => in_array('email', $data['channels'], true) ? 'pending' : 'not_applicable',
                'whatsapp_status' => in_array('whatsapp', $data['channels'], true) ? ($person->whatsapp_opt_in ? 'pending' : 'opted_out') : 'not_applicable',
                'acknowledgement_token' => Str::random(48),
            ]);
        }

        if ($status === 'sent') {
            $summary = $this->dispatchMessage($message, $wa, $sms, $mail);

            if (! empty($summary['direct_wa_ready'])) {
                return redirect()->route('communications.index', ['tab' => 'direct'])
                    ->with('success', "WhatsApp broadcast ready for {$summary['direct_wa_ready']} staff member(s). Click \"Open WhatsApp\" next to each recipient below to send directly from WhatsApp on your phone or laptop.")
                    ->with('whatsapp_direct_url', $summary['first_direct_url'] ?? null)
                    ->with('whatsapp_direct_name', $summary['first_direct_name'] ?? null);
            }

            return redirect()->route('communications.index')
                ->with('success', "Message dispatched to {$recipients->count()} recipient(s) — Submitted: {$summary['submitted']}, Failed: {$summary['failed']}. Check Delivery History for exact channel statuses.");
        }

        AuditService::log('message.created', "Saved message \"{$message->subject}\" for {$recipients->count()} recipient(s) [status: {$status}]", $message, $message->company_id);

        return redirect()->route('communications.index')
            ->with('success', "Message \"{$message->subject}\" saved ({$recipients->count()} intended recipients, status: ".ucfirst(str_replace('_', ' ', $status)).').');
    }

    public function approveAndSend(Message $message, TenantContext $tenant, WhatsAppCloudService $wa, SmsManager $sms, TransactionalEmailService $mail): RedirectResponse
    {
        $tenant->authorizePermission('communications.approve', $message->company_id);
        $tenant->authorizeCompany($message->company_id);

        $summary = $this->dispatchMessage($message, $wa, $sms, $mail);

        if (! empty($summary['direct_wa_ready'])) {
            return redirect()->route('communications.index', ['tab' => 'direct'])
                ->with('success', "Broadcast ready for {$summary['direct_wa_ready']} WhatsApp recipient(s). Click \"Open WhatsApp\" next to each person below to send from your phone or laptop.")
                ->with('whatsapp_direct_url', $summary['first_direct_url'] ?? null)
                ->with('whatsapp_direct_name', $summary['first_direct_name'] ?? null);
        }

        return back()->with('success', "Broadcast processed for {$message->total_recipients} recipient(s) — Submitted: {$summary['submitted']}, Failed: {$summary['failed']}. View Delivery History for full provider results.");
    }

    public function reject(Request $request, Message $message, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('communications.approve', $message->company_id);
        $tenant->authorizeCompany($message->company_id);

        $message->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => $request->input('rejection_reason', 'Returned by approver.'),
        ]);

        AuditService::log('message.rejected', "Rejected message \"{$message->subject}\"", $message, $message->company_id);

        return back()->with('success', 'Message rejected.');
    }

    public function acknowledgements(Request $request, TenantContext $tenant): View
    {
        $tenant->authorizePermission('communications.view');

        $query = Message::with(['company', 'recipients.person', 'recipients.company'])
            ->where('require_acknowledgement', true)
            ->latest();

        $tenant->scopeQuery($query, 'company_id', true);

        $messages = $query->get();
        $selectedId = $request->input('message_id') ?: $messages->first()?->id;
        $selectedMessage = $messages->firstWhere('id', (int) $selectedId);

        return view('communications.acknowledgements', compact('messages', 'selectedMessage'));
    }

    public function exportAcknowledgements(Message $message, TenantContext $tenant, ReportExportService $exporter): StreamedResponse
    {
        $tenant->authorizePermission('communications.view', $message->company_id);
        $tenant->authorizeCompany($message->company_id);

        $headers = ['Staff Name', 'Company', 'Email', 'Delivered At', 'Read At', 'Acknowledged At', 'Status'];
        $rows = $message->recipients()->with(['person', 'company'])->get()->map(fn (MessageRecipient $r) => [
            $r->person?->full_name ?? '—',
            $r->company?->name ?? 'Group',
            $r->email ?? '—',
            $r->delivered_at?->format('Y-m-d H:i') ?? 'Pending',
            $r->read_at?->format('Y-m-d H:i') ?? '—',
            $r->acknowledged_at?->format('Y-m-d H:i') ?? 'Outstanding',
            $r->acknowledged_at ? 'Acknowledged' : 'Outstanding',
        ])->all();

        AuditService::log('message.acknowledgements_exported', "Exported acknowledgement report for message #{$message->id}", $message, $message->company_id);

        return $exporter->exportCsv('acknowledgements_msg_'.$message->id, $headers, $rows);
    }

    public function acknowledge(string $token): View|RedirectResponse
    {
        $recipient = MessageRecipient::with(['message.company', 'person'])->where('acknowledgement_token', $token)->firstOrFail();

        if (! $recipient->read_at) {
            $recipient->read_at = now();
        }
        if (! $recipient->acknowledged_at) {
            $recipient->acknowledged_at = now();
            $recipient->save();
            AuditService::log('message.acknowledged', "{$recipient->person?->full_name} acknowledged \"{$recipient->message?->subject}\"", $recipient->message, $recipient->company_id);
        }

        if (auth()->check() && request()->isMethod('post')) {
            return back()->with('success', 'Compliance acknowledgement recorded.');
        }

        return view('communications.acknowledge-confirmed', compact('recipient'));
    }

    private function dispatchMessage(Message $message, WhatsAppCloudService $wa, SmsManager $sms, TransactionalEmailService $mail): array
    {
        $message->update([
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $channels = $message->channels ?? [];
        $company = $message->company;
        $waCfg = $wa->config();
        $smsCfg = $sms->config();
        $submitted = 0;
        $failed = 0;
        $directWaReady = 0;
        $firstDirectUrl = null;
        $firstDirectName = null;

        foreach ($message->recipients()->with('person')->get() as $rec) {
            $person = $rec->person;
            if (! $person) {
                continue;
            }

            // 1. WhatsApp dispatch
            if (in_array('whatsapp', $channels, true)) {
                $phone = $person->whatsapp_number ?: $person->phone_primary;
                if (! $person->whatsapp_opt_in || empty($phone)) {
                    $rec->whatsapp_status = 'opted_out';
                } elseif ($waCfg['is_direct_app']) {
                    $body = $message->subject."\n\n".$message->body_text;
                    $waUrl = $wa->buildDirectLink($phone, $body);
                    if ($waUrl) {
                        $rec->whatsapp_status = 'ready';
                        DirectMessage::create([
                            'person_id' => $person->id,
                            'company_id' => $rec->company_id,
                            'message_id' => $message->id,
                            'sent_by' => auth()->id(),
                            'channel' => 'whatsapp',
                            'is_test' => false,
                            'recipient_address' => $phone,
                            'body' => $body,
                            'provider' => 'whatsapp_direct_app',
                            'provider_response' => ['direct_url' => $waUrl],
                            'status' => 'ready',
                            'submitted_at' => now(),
                        ]);
                        $directWaReady++;
                        if (! $firstDirectUrl) {
                            $firstDirectUrl = $waUrl;
                            $firstDirectName = $person->full_name;
                        }
                    } else {
                        $rec->whatsapp_status = 'failed';
                        $rec->delivery_error = 'Invalid WhatsApp phone number format.';
                        $failed++;
                    }
                } else {
                    $body = $message->subject."\n\n".$message->body_text;
                    $res = $wa->sendTextOrTemplate($phone, $body, null, [], $company?->whatsapp_phone_number_id);
                    $rec->whatsapp_status = $res['status'];
                    DirectMessage::create([
                        'person_id' => $person->id,
                        'company_id' => $rec->company_id,
                        'message_id' => $message->id,
                        'sent_by' => auth()->id(),
                        'channel' => 'whatsapp',
                        'is_test' => false,
                        'recipient_address' => $phone,
                        'body' => $body,
                        'provider' => 'meta_whatsapp',
                        'provider_message_id' => $res['provider_message_id'] ?? null,
                        'status' => $res['ok'] ? 'submitted' : 'failed',
                        'failure_reason' => $res['error'] ?? null,
                        'submitted_at' => $res['ok'] ? now() : null,
                        'failed_at' => $res['ok'] ? null : now(),
                    ]);
                    $res['ok'] ? $submitted++ : $failed++;
                    if (! $res['ok']) {
                        $rec->delivery_error = $res['error'] ?? null;
                    }
                }
            }

            // 2. SMS dispatch (completely independent from WhatsApp!)
            if (in_array('sms', $channels, true)) {
                $smsPhone = $person->sms_number ?: $person->phone_primary;
                if ($person->sms_opt_in && ! empty($smsPhone)) {
                    $smsBody = $message->subject.': '.$message->body_text;
                    $res = $sms->send($smsPhone, $smsBody);
                    DirectMessage::create([
                        'person_id' => $person->id,
                        'company_id' => $rec->company_id,
                        'message_id' => $message->id,
                        'sent_by' => auth()->id(),
                        'channel' => 'sms',
                        'is_test' => false,
                        'recipient_address' => $smsPhone,
                        'body' => $smsBody,
                        'provider' => $smsCfg['provider'],
                        'provider_message_id' => $res['provider_message_id'] ?? null,
                        'status' => $res['ok'] ? 'submitted' : 'failed',
                        'failure_reason' => $res['error'] ?? null,
                        'submitted_at' => $res['ok'] ? now() : null,
                        'failed_at' => $res['ok'] ? null : now(),
                    ]);
                    $res['ok'] ? $submitted++ : $failed++;
                }
            }

            // 3. Email dispatch
            if (in_array('email', $channels, true)) {
                if (! $person->email_opt_in || empty($rec->email)) {
                    $rec->email_status = 'opted_out';
                } else {
                    $ackUrl = route('communications.acknowledge', $rec->acknowledgement_token);
                    $html = view('emails.announcement', [
                        'messageModel' => $message,
                        'person' => $person,
                        'company' => $company,
                        'ackUrl' => $ackUrl,
                    ])->render();

                    $res = $mail->sendHtmlEmail(
                        $rec->email,
                        $message->subject,
                        $html,
                        $company?->communication_sender_name ?: 'TEAMHUB',
                        $company?->communication_sender_email
                    );
                    $rec->email_status = $res['status'];
                    $res['ok'] ? $submitted++ : $failed++;
                    if (! $res['ok']) {
                        $rec->delivery_error = trim(($rec->delivery_error ? $rec->delivery_error.' | ' : '').($res['error'] ?? ''));
                    }
                }
            }

            $rec->save();
        }

        if ($submitted === 0 && $directWaReady === 0 && $failed > 0) {
            $message->update(['status' => 'failed']);
        } elseif ($failed > 0 && ($submitted > 0 || $directWaReady > 0)) {
            $message->update(['status' => 'partially_failed']);
        }

        AuditService::log('message.dispatched', "Dispatched broadcast \"{$message->subject}\" — Submitted: {$submitted}, Direct WhatsApp ready: {$directWaReady}, Failed: {$failed}", $message, $message->company_id);

        return [
            'submitted' => $submitted,
            'failed' => $failed,
            'direct_wa_ready' => $directWaReady,
            'first_direct_url' => $firstDirectUrl,
            'first_direct_name' => $firstDirectName,
        ];
    }

    private function resolveRecipients(string $type, ?int $companyId, ?int $deptId, array $personIds, TenantContext $tenant)
    {
        $allowedCompanies = $tenant->allowedCompanyIds();

        $query = Person::with('primaryEmployment.company')
            ->where('is_anonymized', false)
            ->whereHas('employments', function ($q) use ($type, $companyId, $deptId, $allowedCompanies) {
                $q->whereIn('employment_status', ['active', 'probation', 'on_leave']);
                if ($allowedCompanies !== null) {
                    $q->whereIn('company_id', $allowedCompanies);
                }
                if ($type === 'company' && $companyId) {
                    $q->where('company_id', $companyId);
                }
                if ($type === 'department' && $deptId) {
                    $q->where('department_id', $deptId);
                }
            });

        if (in_array($type, ['selected', 'individual'], true)) {
            $query->whereIn('id', array_map('intval', $personIds));
        }

        return $query->orderBy('first_name')->get();
    }
}
