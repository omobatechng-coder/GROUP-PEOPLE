<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BackupLog;
use App\Models\BreachIncident;
use App\Models\DataSubjectRequest;
use App\Models\Person;
use App\Models\RetentionPolicy;
use App\Models\SystemSetting;
use App\Models\WhatsappTemplate;
use App\Services\AuditService;
use App\Services\BackupService;
use App\Services\RetentionService;
use App\Services\Sms\SmsManager;
use App\Services\TenantContext;
use App\Services\TransactionalEmailService;
use App\Services\WhatsAppCloudService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingsController extends Controller
{
    public function index(
        Request $request,
        TenantContext $tenant,
        WhatsAppCloudService $wa,
        SmsManager $sms,
        TransactionalEmailService $mail
    ): View {
        $tab = $request->input('tab', 'integrations');

        $waConfig = $wa->config();
        $smsConfig = $sms->config();
        $smsProviders = $sms->providers();
        $mailConfig = $mail->config();
        $waTemplates = WhatsappTemplate::with('company')->orderBy('name')->get();
        $companies = $tenant->accessibleCompanies();

        // Live honest database health check
        $dbHealth = ['ok' => false, 'driver' => config('database.default'), 'message' => ''];
        try {
            DB::select('SELECT 1');
            $dbHealth['ok'] = true;
            $dbHealth['message'] = 'Connected ('.strtoupper((string) config('database.default')).')';
        } catch (\Throwable $e) {
            $dbHealth['message'] = $e->getMessage();
        }

        if (RetentionPolicy::count() === 0) {
            RetentionService::seedDefaults();
        }
        $retentionPolicies = RetentionPolicy::orderBy('id')->get();

        $dsrs = DataSubjectRequest::with(['person', 'company', 'handler'])
            ->when($tenant->effectiveCompanyIds(), fn ($q) => $q->whereIn('company_id', $tenant->effectiveCompanyIds()))
            ->latest()
            ->get();

        $breaches = BreachIncident::with(['company', 'reporter'])
            ->when($tenant->effectiveCompanyIds(), fn ($q) => $q->where(fn ($w) => $w->whereIn('company_id', $tenant->effectiveCompanyIds())->orWhereNull('company_id')))
            ->latest('discovered_at')
            ->get();

        $auditLogs = AuditLog::with(['user', 'company'])
            ->when($tenant->effectiveCompanyIds(), fn ($q) => $q->where(fn ($w) => $w->whereIn('company_id', $tenant->effectiveCompanyIds())->orWhereNull('company_id')))
            ->latest('created_at')
            ->limit(60)
            ->get();

        $backups = BackupLog::with('creator')->latest('created_at')->limit(20)->get();

        $people = Person::where('is_anonymized', false)
            ->whereHas('employments', fn ($q) => $q->whereIn('company_id', $companies->pluck('id')))
            ->orderBy('first_name')
            ->get();

        $settings = [
            'portal_name' => SystemSetting::getValue('portal_name', 'TEAMHUB'),
            'portal_tagline' => SystemSetting::getValue('portal_tagline', 'ONE TEAM. THREE COMPANIES. ONE HUB.'),
            'retention_years' => SystemSetting::getValue('retention_years', '3'),
            'dpo_name' => SystemSetting::getValue('dpo_name', config('teamhub.dpo.name')),
            'dpo_email' => SystemSetting::getValue('dpo_email', config('teamhub.dpo.email')),
            'dpo_phone' => SystemSetting::getValue('dpo_phone', config('teamhub.dpo.phone')),
            'birthday_require_approval' => SystemSetting::getValue('birthday_require_approval', '1'),
            'birthday_draft_days_ahead' => SystemSetting::getValue('birthday_draft_days_ahead', '30'),
            'birthday_send_time' => SystemSetting::getValue('birthday_send_time', '08:00'),
        ];

        return view('settings.index', compact(
            'tab',
            'dbHealth',
            'waConfig',
            'smsConfig',
            'smsProviders',
            'mailConfig',
            'waTemplates',
            'companies',
            'retentionPolicies',
            'dsrs',
            'breaches',
            'auditLogs',
            'backups',
            'people',
            'settings'
        ));
    }

    public function saveGeneral(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('settings.manage');

        $data = $request->validate([
            'portal_name' => ['required', 'string', 'max:80'],
            'portal_tagline' => ['required', 'string', 'max:160'],
            'retention_years' => ['required', 'integer', 'min:3', 'max:15'],
            'dpo_name' => ['required', 'string', 'max:120'],
            'dpo_email' => ['required', 'email', 'max:160'],
            'dpo_phone' => ['nullable', 'string', 'max:40'],
            'birthday_draft_days_ahead' => ['required', 'integer', 'min:7', 'max:90'],
            'birthday_send_time' => ['required', 'string', 'max:10'],
        ]);

        $uid = auth()->id();
        SystemSetting::setValue('branding', 'portal_name', $data['portal_name'], false, $uid);
        SystemSetting::setValue('branding', 'portal_tagline', $data['portal_tagline'], false, $uid);
        SystemSetting::setValue('compliance', 'retention_years', (string) $data['retention_years'], false, $uid);
        SystemSetting::setValue('compliance', 'dpo_name', $data['dpo_name'], false, $uid);
        SystemSetting::setValue('compliance', 'dpo_email', $data['dpo_email'], false, $uid);
        SystemSetting::setValue('compliance', 'dpo_phone', $data['dpo_phone'] ?? '', false, $uid);
        SystemSetting::setValue('automation', 'birthday_require_approval', '1', false, $uid);
        SystemSetting::setValue('automation', 'birthday_draft_days_ahead', (string) $data['birthday_draft_days_ahead'], false, $uid);
        SystemSetting::setValue('automation', 'birthday_send_time', $data['birthday_send_time'], false, $uid);

        AuditService::log('settings.updated', 'Updated general branding, compliance, and birthday settings');

        return redirect()->route('settings.index', ['tab' => 'general'])->with('success', 'General settings saved.');
    }

    public function saveWhatsApp(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('integrations.manage');

        $data = $request->validate([
            'whatsapp_mode' => ['nullable', 'in:direct_app,cloud_api'],
            'whatsapp_business_account_id' => ['nullable', 'string', 'max:120'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:120'],
            'whatsapp_access_token' => ['nullable', 'string', 'max:500'],
            'whatsapp_verify_token' => ['nullable', 'string', 'max:120'],
            'whatsapp_api_version' => ['nullable', 'string', 'max:16'],
            'whatsapp_daily_limit' => ['nullable', 'integer', 'min:50', 'max:100000'],
        ]);

        $uid = auth()->id();
        $mode = $data['whatsapp_mode'] ?? (! empty($data['whatsapp_phone_number_id']) ? 'cloud_api' : 'direct_app');
        SystemSetting::setValue('whatsapp', 'whatsapp_mode', $mode, false, $uid);
        SystemSetting::setValue('whatsapp', 'whatsapp_business_account_id', $data['whatsapp_business_account_id'] ?? '', false, $uid);
        SystemSetting::setValue('whatsapp', 'whatsapp_phone_number_id', $data['whatsapp_phone_number_id'] ?? '', false, $uid);
        if (! empty($data['whatsapp_access_token'])) {
            SystemSetting::setValue('whatsapp', 'whatsapp_access_token', $data['whatsapp_access_token'], true, $uid);
        }
        if (! empty($data['whatsapp_verify_token'])) {
            SystemSetting::setValue('whatsapp', 'whatsapp_verify_token', $data['whatsapp_verify_token'], true, $uid);
        }
        SystemSetting::setValue('whatsapp', 'whatsapp_api_version', $data['whatsapp_api_version'] ?? 'v21.0', false, $uid);
        SystemSetting::setValue('whatsapp', 'whatsapp_daily_limit', (string) ($data['whatsapp_daily_limit'] ?? 250), false, $uid);

        AuditService::log('integration.whatsapp_updated', "Updated WhatsApp settings (mode: {$mode})");

        $msg = $mode === 'direct_app'
            ? 'WhatsApp set to Direct App mode — clicking Send WhatsApp opens WhatsApp directly on your phone or laptop.'
            : 'Meta WhatsApp Cloud API credentials saved securely (tokens encrypted and never displayed in full).';

        return redirect()->route('settings.index', ['tab' => 'whatsapp'])->with('success', $msg);
    }

    public function testWhatsApp(TenantContext $tenant, WhatsAppCloudService $wa): RedirectResponse
    {
        $tenant->authorizePermission('integrations.manage');
        $result = $wa->testConnection();
        AuditService::log('integration.whatsapp_test', 'Meta WhatsApp API connection test: '.$result['status'].' — '.$result['message']);

        $returnTab = request()->input('return_tab', 'whatsapp');
        if ($result['ok']) {
            return redirect()->route('settings.index', ['tab' => $returnTab])->with('success', $result['message']);
        }

        return redirect()->route('settings.index', ['tab' => $returnTab])->withErrors(['whatsapp' => $result['message']]);
    }

    public function saveSms(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('integrations.manage');

        $data = $request->validate([
            'sms_provider' => ['required', 'in:termii,custom_http'],
            'sms_api_key' => ['nullable', 'string', 'max:400'],
            'sms_sender_id' => ['nullable', 'string', 'max:32'],
            'sms_endpoint' => ['nullable', 'url', 'max:240'],
            'sms_termii_channel' => ['nullable', 'in:generic,dnd,whatsapp'],
        ]);

        $uid = auth()->id();
        SystemSetting::setValue('sms', 'sms_provider', $data['sms_provider'], false, $uid);
        if (! empty($data['sms_api_key'])) {
            SystemSetting::setValue('sms', 'sms_api_key', $data['sms_api_key'], true, $uid);
        }
        SystemSetting::setValue('sms', 'sms_sender_id', $data['sms_sender_id'] ?? '', false, $uid);
        SystemSetting::setValue('sms', 'sms_endpoint', $data['sms_endpoint'] ?? 'https://v3.api.termii.com', false, $uid);
        SystemSetting::setValue('sms', 'sms_termii_channel', $data['sms_termii_channel'] ?? 'generic', false, $uid);

        AuditService::log('integration.sms_updated', "Updated SMS provider configuration ({$data['sms_provider']}; API key encrypted at rest)");

        return redirect()->route('settings.index', ['tab' => 'sms'])->with('success', 'SMS provider settings saved securely.');
    }

    public function testSms(TenantContext $tenant, SmsManager $sms): RedirectResponse
    {
        $tenant->authorizePermission('integrations.manage');
        $result = $sms->testConnection();
        AuditService::log('integration.sms_test', 'SMS provider connection test: '.$result['status'].' — '.$result['message']);

        $returnTab = request()->input('return_tab', 'sms');
        if ($result['ok']) {
            return redirect()->route('settings.index', ['tab' => $returnTab])->with('success', $result['message']);
        }

        return redirect()->route('settings.index', ['tab' => $returnTab])->withErrors(['sms' => $result['message']]);
    }

    public function saveEmail(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('integrations.manage');

        $data = $request->validate([
            'smtp_host' => ['nullable', 'string', 'max:180'],
            'smtp_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtp_username' => ['nullable', 'string', 'max:180'],
            'smtp_password' => ['nullable', 'string', 'max:300'],
            'smtp_encryption' => ['required', 'in:tls,ssl,none'],
            'mail_from_address' => ['required', 'email', 'max:180'],
            'mail_from_name' => ['required', 'string', 'max:140'],
        ]);

        $uid = auth()->id();
        SystemSetting::setValue('email', 'smtp_host', $data['smtp_host'] ?? '', false, $uid);
        SystemSetting::setValue('email', 'smtp_port', (string) $data['smtp_port'], false, $uid);
        SystemSetting::setValue('email', 'smtp_username', $data['smtp_username'] ?? '', false, $uid);
        if (! empty($data['smtp_password'])) {
            SystemSetting::setValue('email', 'smtp_password', $data['smtp_password'], true, $uid);
        }
        SystemSetting::setValue('email', 'smtp_encryption', $data['smtp_encryption'], false, $uid);
        SystemSetting::setValue('email', 'mail_from_address', $data['mail_from_address'], false, $uid);
        SystemSetting::setValue('email', 'mail_from_name', $data['mail_from_name'], false, $uid);

        AuditService::log('integration.email_updated', 'Updated SMTP email configuration (password encrypted at rest)');

        return redirect()->route('settings.index', ['tab' => 'email'])->with('success', 'Transactional email configuration saved securely.');
    }

    public function testEmail(TenantContext $tenant, TransactionalEmailService $mail): RedirectResponse
    {
        $tenant->authorizePermission('integrations.manage');
        $result = $mail->testConnection();
        AuditService::log('integration.email_test', 'SMTP connection test: '.$result['status'].' — '.$result['message']);

        $returnTab = request()->input('return_tab', 'email');
        if ($result['ok']) {
            return redirect()->route('settings.index', ['tab' => $returnTab])->with('success', $result['message']);
        }

        return redirect()->route('settings.index', ['tab' => $returnTab])->withErrors(['email' => $result['message']]);
    }

    public function updateRetentionPolicy(Request $request, RetentionPolicy $policy, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('compliance.manage');

        $data = $request->validate([
            'retention_days' => ['required', 'integer', 'min:0', 'max:7300'],
            'blocks_erasure_during_period' => ['nullable', 'boolean'],
        ]);

        if ($policy->category_key === 'employment_wage_records' && (int) $data['retention_days'] < 1095) {
            return back()->withErrors(['retention' => 'Nigeria Labour Act Section 75 requires at least 1,095 days (3 years) retention for statutory employment & wage registers.']);
        }

        $policy->update([
            'retention_days' => (int) $data['retention_days'],
            'blocks_erasure_during_period' => $request->boolean('blocks_erasure_during_period'),
        ]);

        AuditService::log('ndpa.retention_policy_updated', "Updated retention policy \"{$policy->category_name}\" to {$policy->retention_days} days", $policy);

        return redirect()->route('settings.index', ['tab' => 'compliance'])->with('success', "Updated retention rule for {$policy->category_name}.");
    }

    public function storeDsr(Request $request, TenantContext $tenant, RetentionService $retention): RedirectResponse
    {
        $data = $request->validate([
            'person_id' => ['required', 'exists:people,id'],
            'request_type' => ['required', 'in:access,correction,erasure'],
            'record_category' => ['nullable', 'string', 'max:64'],
            'description' => ['required', 'string', 'max:1500'],
        ]);

        $person = Person::with('primaryEmployment')->findOrFail($data['person_id']);
        $companyId = $person->primaryEmployment?->company_id ?: $tenant->accessibleCompanies()->first()?->id;
        $category = $data['record_category'] ?: 'all_records';

        $status = 'pending';
        $retentionNote = null;

        if ($data['request_type'] === 'erasure') {
            $eval = $retention->evaluateErasure($person, $category);
            $retentionNote = $eval['summary'];
            if ($eval['status'] === 'blocked_retention') {
                $status = 'blocked_retention';
            } elseif ($eval['status'] === 'partial_erasure_available') {
                $status = 'in_review';
            }
        }

        $dsr = DataSubjectRequest::create([
            'person_id' => $person->id,
            'company_id' => $companyId,
            'request_type' => $data['request_type'],
            'record_category' => $category,
            'description' => $data['description'],
            'status' => $status,
            'retention_check_notes' => $retentionNote,
        ]);

        AuditService::log('ndpa.dsr_created', "Logged NDPA DSR ({$dsr->request_type} / {$category}) for {$person->full_name} [status: {$status}]", $dsr, $companyId);

        return redirect()->route('settings.index', ['tab' => 'compliance'])
            ->with('success', $retentionNote ?: 'NDPA Data Subject Request logged for review.');
    }

    public function resolveDsr(Request $request, DataSubjectRequest $dsr, TenantContext $tenant, RetentionService $retention): RedirectResponse
    {
        $tenant->authorizePermission('compliance.manage');
        $data = $request->validate([
            'status' => ['required', 'in:in_review,completed,blocked_retention,rejected'],
            'retention_check_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $notes = $data['retention_check_notes'] ?? $dsr->retention_check_notes;

        if ($dsr->request_type === 'erasure' && $data['status'] === 'completed') {
            $result = $retention->executeSelectiveErasure($dsr->person, $dsr->record_category ?: 'all_records');
            $eval = $result['evaluation'];

            if (empty($result['purged_categories']) && $eval['status'] === 'blocked_retention') {
                return back()->withErrors(['dsr' => 'Erasure blocked for requested statutory category: '.$eval['summary']]);
            }

            $notes = 'Executed category-scoped erasure. Purged: '.implode(', ', $result['purged_categories']).'. '.$eval['summary'];
        }

        $dsr->update([
            'status' => $data['status'],
            'retention_check_notes' => $notes,
            'handled_by' => auth()->id(),
            'handled_at' => now(),
        ]);

        AuditService::log('ndpa.dsr_updated', "Updated DSR #{$dsr->id} ({$dsr->record_category}) to {$data['status']}", $dsr, $dsr->company_id);

        return redirect()->route('settings.index', ['tab' => 'compliance'])->with('success', 'Data Subject Request processed.');
    }

    public function storeBreach(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('compliance.manage');

        $data = $request->validate([
            'company_id' => ['nullable', 'exists:companies,id'],
            'title' => ['required', 'string', 'max:180'],
            'severity' => ['required', 'in:low,medium,high,critical'],
            'discovered_at' => ['required', 'date'],
            'affected_staff_count' => ['required', 'integer', 'min:0'],
            'description' => ['required', 'string', 'max:2500'],
            'mitigation_measures' => ['nullable', 'string', 'max:2500'],
        ]);

        $discovered = Carbon::parse($data['discovered_at']);
        $breach = BreachIncident::create([
            'company_id' => ! empty($data['company_id']) ? (int) $data['company_id'] : null,
            'title' => $data['title'],
            'severity' => $data['severity'],
            'discovered_at' => $discovered,
            'ndpc_deadline_at' => $discovered->copy()->addHours(72),
            'affected_staff_count' => $data['affected_staff_count'],
            'description' => $data['description'],
            'mitigation_measures' => $data['mitigation_measures'] ?? null,
            'status' => 'open',
            'reported_by' => auth()->id(),
        ]);

        AuditService::log('ndpa.breach_logged', "Logged NDPA breach incident \"{$breach->title}\"", $breach, $breach->company_id);

        return redirect()->route('settings.index', ['tab' => 'compliance'])->with('success', 'Breach incident recorded with 72-hour NDPC reporting deadline.');
    }

    public function runBackup(TenantContext $tenant, BackupService $backups): RedirectResponse
    {
        $tenant->authorizePermission('backups.manage');
        $log = $backups->runBackup(auth()->id());

        return redirect()->route('settings.index', ['tab' => 'backups'])
            ->with('success', "Database backup {$log->filename} completed ({$log->file_size} bytes) in private storage.");
    }

    public function downloadBackup(BackupLog $backup, TenantContext $tenant, BackupService $backups): BinaryFileResponse
    {
        $tenant->authorizePermission('backups.manage');
        $path = $backups->backupPath($backup);
        if (! $path) {
            abort(404, 'Backup archive not found.');
        }

        AuditService::log('system.backup_downloaded', "Downloaded private backup archive {$backup->filename}", $backup);

        return response()->download($path, $backup->filename);
    }

    public function whatsappWebhookVerify(Request $request, WhatsAppCloudService $wa): Response
    {
        $mode = $request->query('hub_mode', $request->query('hub.mode'));
        $token = $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $challenge = $request->query('hub_challenge', $request->query('hub.challenge'));

        $expected = $wa->config()['verify_token'];
        if ($mode === 'subscribe' && ! empty($expected) && hash_equals((string) $expected, (string) $token)) {
            return response((string) $challenge, 200);
        }

        return response('Forbidden', 403);
    }

    public function whatsappWebhookReceive(Request $request, WhatsAppCloudService $wa): JsonResponse
    {
        $result = $wa->handleInboundWebhook($request->all());

        return response()->json(['status' => 'ok'] + $result);
    }

    public function smsWebhookReceive(Request $request, SmsManager $sms): JsonResponse
    {
        $updated = $sms->handleDeliveryCallback($request->all());

        return response()->json(['status' => 'ok', 'updated' => $updated]);
    }
}
