<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\Person;
use App\Services\AuditService;
use App\Services\ReportExportService;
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

        $base = Message::query();
        if (! $user->isEmployeeOnly()) {
            $tenant->scopeQuery($base, 'company_id', true);
        }

        $stats = [
            'draft' => (clone $base)->where('status', 'draft')->count(),
            'pending_approval' => (clone $base)->where('status', 'pending_approval')->count(),
            'scheduled' => (clone $base)->where('status', 'scheduled')->count(),
            'sent' => (clone $base)->whereIn('status', ['sent', 'partially_failed'])->count(),
            'failed' => (clone $base)->where('status', 'failed')->count(),
            'rejected' => (clone $base)->where('status', 'rejected')->count(),
        ];

        $companies = $tenant->accessibleCompanies();

        return view('communications.index', compact('messages', 'stats', 'companies'));
    }

    public function create(TenantContext $tenant): View
    {
        $tenant->authorizePermission('communications.manage');

        $companies = $tenant->accessibleCompanies();
        $departments = Department::with('company')->whereIn('company_id', $companies->pluck('id'))->orderBy('name')->get();
        $people = Person::with('primaryEmployment.company')
            ->whereHas('employments', function ($q) use ($companies) {
                $q->whereIn('company_id', $companies->pluck('id'))
                    ->whereIn('employment_status', ['active', 'probation', 'on_leave']);
            })
            ->orderBy('first_name')
            ->get();

        return view('communications.create', compact('companies', 'departments', 'people'));
    }

    public function audiencePreview(Request $request, TenantContext $tenant): JsonResponse
    {
        $tenant->authorizePermission('communications.manage');
        $recipients = $this->resolveRecipients(
            $request->input('audience_type', 'group'),
            $request->input('company_id') ? (int) $request->input('company_id') : null,
            $request->input('department_id') ? (int) $request->input('department_id') : null,
            (array) $request->input('person_ids', []),
            $tenant
        );

        return response()->json([
            'count' => $recipients->count(),
            'whatsapp_opted_in' => $recipients->where('whatsapp_opt_in', true)->count(),
            'email_opted_in' => $recipients->where('email_opt_in', true)->count(),
            'sample' => $recipients->take(6)->map(fn ($p) => [
                'name' => $p->full_name,
                'company' => $p->primaryEmployment?->company?->short_name ?? 'Group',
                'email' => $p->work_email,
            ])->values(),
        ]);
    }

    public function store(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('communications.manage');

        $data = $request->validate([
            'audience_type' => ['required', 'in:group,company,department,selected,individual'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'person_ids' => ['nullable', 'array'],
            'person_ids.*' => ['exists:people,id'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['in:email,whatsapp'],
            'subject' => ['required', 'string', 'max:200'],
            'body_html' => ['required', 'string', 'max:15000'],
            'require_acknowledgement' => ['nullable', 'boolean'],
            'scheduled_at' => ['nullable', 'date'],
            'submit_action' => ['required', 'in:draft,submit_approval,schedule'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg,xlsx', 'max:5120'],
        ]);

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

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('message-attachments', 'local');
            $attachmentName = $request->file('attachment')->getClientOriginalName();
        }

        $status = match ($data['submit_action']) {
            'draft' => 'draft',
            'schedule' => ! empty($data['scheduled_at']) ? 'scheduled' : 'pending_approval',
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
            'body_text' => strip_tags($data['body_html']),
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
                'whatsapp_number' => $person->whatsapp_number,
                'email_status' => in_array('email', $data['channels'], true) ? 'pending' : 'not_applicable',
                'whatsapp_status' => in_array('whatsapp', $data['channels'], true) ? ($person->whatsapp_opt_in ? 'pending' : 'opted_out') : 'not_applicable',
                'acknowledgement_token' => Str::random(48),
            ]);
        }

        AuditService::log('message.created', "Composed announcement \"{$message->subject}\" for {$recipients->count()} recipient(s) [status: {$status}]", $message, $message->company_id);

        return redirect()->route('communications.index')
            ->with('success', "Announcement \"{$message->subject}\" saved ({$recipients->count()} intended recipients).");
    }

    public function approveAndSend(Message $message, TenantContext $tenant, WhatsAppCloudService $wa, TransactionalEmailService $mail): RedirectResponse
    {
        $tenant->authorizePermission('communications.approve', $message->company_id);
        $tenant->authorizeCompany($message->company_id);

        $message->update([
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $channels = $message->channels ?? [];
        $company = $message->company;

        foreach ($message->recipients()->with('person')->get() as $rec) {
            $person = $rec->person;
            if (! $person) {
                continue;
            }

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
                        $company?->communication_sender_name ?: 'TEAMHUB Portal',
                        $company?->communication_sender_email
                    );
                    $rec->email_status = $res['status'];
                    if (! $res['ok']) {
                        $rec->delivery_error = $res['error'] ?? null;
                    } else {
                        $rec->delivered_at = now();
                    }
                }
            }

            if (in_array('whatsapp', $channels, true)) {
                if (! $person->whatsapp_opt_in || empty($rec->whatsapp_number)) {
                    $rec->whatsapp_status = 'opted_out';
                } else {
                    $res = $wa->sendTextOrTemplate(
                        $rec->whatsapp_number,
                        $message->subject."\n\n".$message->body_text."\n\nReply STOP to opt out.",
                        null,
                        [],
                        $company?->whatsapp_phone_number_id
                    );
                    $rec->whatsapp_status = $res['status'];
                    if (! $res['ok']) {
                        $rec->delivery_error = trim(($rec->delivery_error ? $rec->delivery_error.' | ' : '').($res['error'] ?? ''));
                    } else {
                        $rec->delivered_at = now();
                    }
                }
            }

            // Record portal inbox availability timestamp
            $rec->delivered_at = $rec->delivered_at ?? now();
            $rec->save();
        }

        AuditService::log('message.dispatched', "Approved and dispatched message \"{$message->subject}\" to {$message->total_recipients} recipients", $message, $message->company_id);

        return back()->with('success', "Announcement approved and published to TEAMHUB portal inbox ({$message->total_recipients} recipients). External WhatsApp/SMTP statuses reflect live provider configuration.");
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

        return back()->with('success', 'Message rejected and returned to drafts.');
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
            return back()->with('success', 'Thank you — your compliance acknowledgement has been recorded.');
        }

        return view('communications.acknowledge-confirmed', compact('recipient'));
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
