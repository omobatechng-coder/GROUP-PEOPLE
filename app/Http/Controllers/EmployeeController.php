<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Department;
use App\Models\DirectMessage;
use App\Models\Employment;
use App\Models\EmploymentMovement;
use App\Models\LeaveBalance;
use App\Models\Person;
use App\Models\ProfileChangeRequest;
use App\Services\AuditService;
use App\Services\ReportExportService;
use App\Services\Sms\SmsManager;
use App\Services\TenantContext;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    public function index(Request $request, TenantContext $tenant): View|RedirectResponse
    {
        $user = auth()->user();
        if ($user->isEmployeeOnly() && $user->person_id) {
            return redirect()->route('employees.show', $user->person_id);
        }
        $tenant->authorizePermission('employees.view');

        $companyIds = $tenant->effectiveCompanyIds();
        $deptIds = $user->accessibleDepartmentIds();

        $query = Person::with(['employments.company', 'employments.department', 'user'])
            ->where('is_anonymized', false);

        if ($companyIds !== null || $deptIds !== null) {
            $query->whereHas('employments', function ($q) use ($companyIds, $deptIds) {
                if ($companyIds !== null) {
                    $q->whereIn('company_id', $companyIds);
                }
                if ($deptIds !== null) {
                    $q->whereIn('department_id', $deptIds);
                }
            });
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($w) use ($search) {
                $w->where('first_name', 'like', "%{$search}%")
                    ->orWhere('middle_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('preferred_name', 'like', "%{$search}%")
                    ->orWhere('staff_reference', 'like', "%{$search}%")
                    ->orWhere('work_email', 'like', "%{$search}%")
                    ->orWhere('phone_primary', 'like', "%{$search}%")
                    ->orWhereHas('employments', fn ($e) => $e->where('staff_id', 'like', "%{$search}%")->orWhere('job_title', 'like', "%{$search}%"));
            });
        }

        $filterCompany = $request->input('company_id');
        if ($filterCompany && $user->canAccessCompany((int) $filterCompany)) {
            $query->whereHas('employments', fn ($e) => $e->where('company_id', (int) $filterCompany));
        }
        if ($filterDept = $request->input('department_id')) {
            $query->whereHas('employments', fn ($e) => $e->where('department_id', (int) $filterDept));
        }
        if ($filterStatus = $request->input('employment_status')) {
            $query->whereHas('employments', fn ($e) => $e->where('employment_status', $filterStatus));
        }

        $people = $query->orderBy('first_name')->orderBy('last_name')->paginate(20)->withQueryString();

        $companies = $tenant->accessibleCompanies();
        $departments = Department::with('company')
            ->when($companyIds !== null, fn ($q) => $q->whereIn('company_id', $companyIds))
            ->when($deptIds !== null, fn ($q) => $q->whereIn('id', $deptIds))
            ->orderBy('company_id')->orderBy('name')
            ->get();

        return view('employees.index', compact('people', 'companies', 'departments'));
    }

    public function create(TenantContext $tenant): View
    {
        $tenant->authorizePermission('employees.manage');

        $companies = $tenant->accessibleCompanies();
        $departments = Department::with('company')
            ->whereIn('company_id', $companies->pluck('id'))
            ->orderBy('company_id')->orderBy('name')
            ->get();

        return view('employees.create', compact('companies', 'departments'));
    }

    public function store(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('employees.manage');

        // Support both streamlined single full_name input and first_name/last_name inputs
        $fullName = trim((string) $request->input('full_name', ''));
        if ($fullName !== '' && ! $request->filled('first_name')) {
            $parts = preg_split('/\s+/', $fullName);
            $firstName = array_shift($parts);
            $lastName = count($parts) > 0 ? array_pop($parts) : $firstName;
            $middleName = count($parts) > 0 ? implode(' ', $parts) : null;
            $request->merge([
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
            ]);
        }

        // Support both streamlined single company_id form fields and multi-assignment array
        if (! $request->has('assignments') && $request->filled('company_id')) {
            $request->merge([
                'assignments' => [[
                    'company_id' => $request->input('company_id'),
                    'department_id' => $request->input('department_id'),
                    'staff_id' => $request->input('staff_id'),
                    'job_title' => $request->input('job_title'),
                    'employment_type' => $request->input('employment_type', 'full_time'),
                    'employment_status' => $request->input('employment_status', 'active'),
                    'work_location' => $request->input('work_location'),
                    'start_date' => $request->input('start_date', now()->toDateString()),
                ]],
            ]);
        }

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'preferred_name' => ['nullable', 'string', 'max:80'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'work_email' => ['nullable', 'email', 'max:160'],
            'phone_primary' => ['required', 'string', 'max:40'],
            'whatsapp_number' => ['nullable', 'string', 'max:40'],
            'sms_number' => ['nullable', 'string', 'max:40'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'assignments' => ['required', 'array', 'min:1'],
            'assignments.*.company_id' => ['required', 'exists:companies,id'],
            'assignments.*.department_id' => ['nullable', 'exists:departments,id'],
            'assignments.*.staff_id' => ['nullable', 'string', 'max:32'],
            'assignments.*.job_title' => ['required', 'string', 'max:140'],
            'assignments.*.employment_type' => ['nullable', 'in:full_time,part_time,contract,intern'],
            'assignments.*.employment_status' => ['required', 'in:active,probation,on_leave,suspended,exited'],
            'assignments.*.work_location' => ['nullable', 'string', 'max:120'],
            'assignments.*.start_date' => ['required', 'date'],
        ]);

        foreach ($data['assignments'] as $asgn) {
            $tenant->authorizeCompany((int) $asgn['company_id']);
        }

        // NOTE: Adding an employee NEVER automatically creates a portal login account.
        $person = DB::transaction(function () use ($request, $data) {
            $photoPath = null;
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store('photos', 'local');
            }

            $nextId = ((int) Person::max('id')) + 1;
            $ref = 'TH-'.now()->format('Y').'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
            while (Person::where('staff_reference', $ref)->exists()) {
                $nextId++;
                $ref = 'TH-'.now()->format('Y').'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
            }

            $waOpt = $request->boolean('whatsapp_opt_in', false);
            $smsOpt = $request->boolean('sms_opt_in', true);
            $emailOpt = $request->boolean('email_opt_in', true);

            $person = Person::create([
                'staff_reference' => $ref,
                'first_name' => trim($data['first_name']),
                'middle_name' => ! empty($data['middle_name']) ? trim($data['middle_name']) : null,
                'last_name' => trim($data['last_name']),
                'preferred_name' => ! empty($data['preferred_name']) ? trim($data['preferred_name']) : null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'photo_path' => $photoPath,
                'work_email' => ! empty($data['work_email']) ? trim($data['work_email']) : null,
                'phone_primary' => trim($data['phone_primary']),
                'whatsapp_number' => ! empty($data['whatsapp_number']) ? trim($data['whatsapp_number']) : trim($data['phone_primary']),
                'sms_number' => ! empty($data['sms_number']) ? trim($data['sms_number']) : trim($data['phone_primary']),
                'whatsapp_opt_in' => $waOpt,
                'whatsapp_opt_in_at' => $waOpt ? now() : null,
                'sms_opt_in' => $smsOpt,
                'sms_opt_in_at' => $smsOpt ? now() : null,
                'email_opt_in' => $emailOpt,
                'email_opt_in_at' => $emailOpt ? now() : null,
                'privacy_notice_accepted_at' => now(),
                'is_demo' => false,
            ]);

            foreach ($data['assignments'] as $idx => $asgn) {
                $company = Company::findOrFail((int) $asgn['company_id']);
                $staffId = ! empty($asgn['staff_id']) ? strtoupper(trim($asgn['staff_id'])) : $this->generateStaffId($company);

                $emp = Employment::create([
                    'person_id' => $person->id,
                    'company_id' => $company->id,
                    'department_id' => ! empty($asgn['department_id']) ? (int) $asgn['department_id'] : null,
                    'staff_id' => $staffId,
                    'job_title' => trim($asgn['job_title']),
                    'employment_type' => $asgn['employment_type'] ?? 'full_time',
                    'employment_status' => $asgn['employment_status'],
                    'work_location' => $asgn['work_location'] ?? null,
                    'start_date' => $asgn['start_date'],
                    'is_primary' => $idx === 0,
                    'onboarding_status' => 'completed',
                ]);

                EmploymentMovement::create([
                    'person_id' => $person->id,
                    'employment_id' => $emp->id,
                    'to_company_id' => $emp->company_id,
                    'to_department_id' => $emp->department_id,
                    'movement_type' => $idx === 0 ? 'hire' : 'company_assignment',
                    'new_job_title' => $emp->job_title,
                    'effective_date' => $emp->start_date,
                    'notes' => $idx === 0 ? 'Added to TEAMHUB staff directory' : 'Additional company assignment',
                    'created_by' => auth()->id(),
                ]);

                if ($idx === 0) {
                    LeaveBalance::firstOrCreate(
                        ['person_id' => $person->id, 'company_id' => $emp->company_id, 'year' => (int) now()->format('Y'), 'leave_type' => 'annual'],
                        ['entitled_days' => (int) ($company->settings['default_annual_leave_days'] ?? 20), 'used_days' => 0]
                    );
                }
            }

            return $person;
        });

        AuditService::log('employee.created', "Added staff member {$person->full_name} ({$person->staff_reference})", $person);

        return redirect()->route('employees.show', $person->id)
            ->with('success', "{$person->full_name} has been saved to the database. You can now send a WhatsApp or SMS test message directly from their profile.");
    }

    public function show(Person $person, Request $request, TenantContext $tenant, WhatsAppCloudService $wa, SmsManager $sms): View
    {
        $user = auth()->user();
        $isSelf = $user->person_id && (int) $user->person_id === (int) $person->id;

        if (! $isSelf) {
            $tenant->authorizePermission('employees.view');
            $personCompanyIds = $person->employments()->pluck('company_id')->all();
            $allowed = $user->accessibleCompanyIds();
            if ($allowed !== null && empty(array_intersect($personCompanyIds, $allowed))) {
                abort(403, 'You are not authorised to view staff belonging to another company.');
            }
            $deptIds = $user->accessibleDepartmentIds();
            if ($deptIds !== null) {
                $personDeptIds = $person->employments()->pluck('department_id')->all();
                if (empty(array_intersect($personDeptIds, $deptIds))) {
                    abort(403, 'You are only authorised to view staff within your department.');
                }
            }
        }

        $person->load([
            'employments.company',
            'employments.department',
            'documents.company',
            'trainingRecords.company',
            'leaveRequests.company',
            'leaveBalances.company',
            'performanceReviews.cycle',
            'performanceReviews.reviewer',
            'messageRecipients.message',
            'directMessages.sender',
            'movements.fromCompany',
            'movements.toCompany',
            'movements.toDepartment',
            'profileChangeRequests',
            'user.roleAssignments.role',
        ]);

        $canViewSensitive = $isSelf || $user->hasPermission('employees.view_sensitive');
        $activeTab = $request->input('tab', 'overview');
        $companies = $tenant->accessibleCompanies();
        $departments = Department::with('company')->whereIn('company_id', $companies->pluck('id'))->orderBy('name')->get();
        $waConfig = $wa->config();
        $smsConfig = $sms->config();

        $activityLogs = AuditLog::with('user')
            ->where(function ($q) use ($person) {
                $q->where(fn ($s) => $s->where('entity_type', 'Person')->where('entity_id', $person->id))
                    ->orWhere('description', 'like', "%{$person->staff_reference}%");
            })
            ->latest('created_at')
            ->limit(25)
            ->get();

        return view('employees.show', compact(
            'person',
            'canViewSensitive',
            'isSelf',
            'activeTab',
            'companies',
            'departments',
            'waConfig',
            'smsConfig',
            'activityLogs'
        ));
    }

    public function edit(Person $person, TenantContext $tenant): View
    {
        $tenant->authorizePermission('employees.manage');
        $this->authorizePersonAccess($person);

        return view('employees.edit', compact('person'));
    }

    public function update(Request $request, Person $person, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('employees.manage');
        $this->authorizePersonAccess($person);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'preferred_name' => ['nullable', 'string', 'max:80'],
            'date_of_birth' => ['nullable', 'date'],
            'work_email' => ['nullable', 'email', 'max:160'],
            'personal_email' => ['nullable', 'email', 'max:160'],
            'phone_primary' => ['required', 'string', 'max:40'],
            'whatsapp_number' => ['nullable', 'string', 'max:40'],
            'sms_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:400'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:64'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        if ($request->hasFile('photo')) {
            $person->photo_path = $request->file('photo')->store('photos', 'local');
        }

        $waOpt = $request->boolean('whatsapp_opt_in');
        $smsOpt = $request->boolean('sms_opt_in');
        $emailOpt = $request->boolean('email_opt_in', true);

        $person->fill([
            'first_name' => trim($data['first_name']),
            'middle_name' => $data['middle_name'] ?? null,
            'last_name' => trim($data['last_name']),
            'preferred_name' => $data['preferred_name'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? $person->date_of_birth,
            'work_email' => $data['work_email'] ?? null,
            'personal_email' => $data['personal_email'] ?? null,
            'phone_primary' => trim($data['phone_primary']),
            'whatsapp_number' => ! empty($data['whatsapp_number']) ? trim($data['whatsapp_number']) : trim($data['phone_primary']),
            'sms_number' => ! empty($data['sms_number']) ? trim($data['sms_number']) : trim($data['phone_primary']),
            'address' => $data['address'] ?? null,
            'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
            'emergency_contact_relationship' => $data['emergency_contact_relationship'] ?? null,
            'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
            'whatsapp_opt_in' => $waOpt,
            'whatsapp_opt_in_at' => $waOpt && ! $person->whatsapp_opt_in ? now() : $person->whatsapp_opt_in_at,
            'whatsapp_opt_out_at' => ! $waOpt && $person->whatsapp_opt_in ? now() : $person->whatsapp_opt_out_at,
            'sms_opt_in' => $smsOpt,
            'sms_opt_in_at' => $smsOpt && ! $person->sms_opt_in ? now() : $person->sms_opt_in_at,
            'sms_opt_out_at' => ! $smsOpt && $person->sms_opt_in ? now() : $person->sms_opt_out_at,
            'email_opt_in' => $emailOpt,
            'email_opt_out_at' => ! $emailOpt && $person->email_opt_in ? now() : $person->email_opt_out_at,
        ])->save();

        AuditService::log('employee.updated', "Updated staff profile for {$person->full_name} ({$person->staff_reference})", $person);

        return redirect()->route('employees.show', $person->id)->with('success', 'Staff profile updated.');
    }

    /**
     * Send a direct WhatsApp message or WhatsApp Test message from an employee's profile.
     */
    public function sendWhatsApp(Request $request, Person $person, TenantContext $tenant, WhatsAppCloudService $wa): RedirectResponse
    {
        $tenant->authorizePermission('communications.manage');
        $this->authorizePersonAccess($person);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'template_name' => ['nullable', 'string', 'max:120'],
            'is_test' => ['nullable', 'boolean'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        if (! empty($data['idempotency_key']) && DirectMessage::where('idempotency_key', $data['idempotency_key'])->exists()) {
            return back()->with('status', 'This WhatsApp message was already submitted (duplicate send prevented).');
        }

        $targetPhone = $person->whatsapp_number ?: $person->phone_primary;
        if (empty($targetPhone)) {
            return back()->withErrors(['whatsapp' => 'This employee has no registered WhatsApp number. Update their contact information first.']);
        }

        if (! $person->whatsapp_opt_in) {
            return back()->withErrors(['whatsapp' => "Cannot send WhatsApp message: {$person->full_name} has not opted in to WhatsApp communications."]);
        }

        $company = $person->primaryEmployment?->company;
        $isTest = $request->boolean('is_test');

        $dm = DirectMessage::create([
            'person_id' => $person->id,
            'company_id' => $company?->id,
            'sent_by' => auth()->id(),
            'channel' => 'whatsapp',
            'is_test' => $isTest,
            'recipient_address' => $targetPhone,
            'body' => $data['body'],
            'template_name' => ! empty($data['template_name']) ? trim($data['template_name']) : null,
            'provider' => 'meta_whatsapp',
            'idempotency_key' => $data['idempotency_key'] ?: Str::uuid()->toString(),
            'status' => 'pending',
        ]);

        $waCfg = $wa->config();

        if ($waCfg['is_direct_app']) {
            $waUrl = $wa->buildDirectLink($targetPhone, $data['body']);
            if (! $waUrl) {
                $dm->update([
                    'provider' => 'whatsapp_direct_app',
                    'status' => 'failed',
                    'failure_reason' => 'Invalid WhatsApp phone number format. Include country code or 11-digit Nigerian number.',
                    'failed_at' => now(),
                ]);

                return redirect()->route('employees.show', ['person' => $person->id, 'tab' => 'communications'])
                    ->withErrors(['whatsapp' => 'Invalid WhatsApp phone number format. Please update the employee phone number.']);
            }

            $dm->update([
                'provider' => 'whatsapp_direct_app',
                'status' => 'opened',
                'provider_response' => ['direct_url' => $waUrl],
                'submitted_at' => now(),
            ]);

            AuditService::log(
                'whatsapp.opened_in_app',
                'Opened WhatsApp '.($isTest ? 'test ' : '')."message directly on device for {$person->full_name} ({$targetPhone})",
                $dm,
                $company?->id
            );

            return redirect()->route('employees.show', ['person' => $person->id, 'tab' => 'communications'])
                ->with('success', "WhatsApp message logged for {$person->full_name} and ready in WhatsApp on your phone or laptop.")
                ->with('whatsapp_direct_url', $waUrl)
                ->with('whatsapp_direct_name', $person->full_name);
        }

        $result = $wa->sendTextOrTemplate(
            $targetPhone,
            $data['body'],
            $dm->template_name,
            $dm->template_name ? [$person->full_name, $company?->name ?? 'TEAMHUB'] : [],
            $company?->whatsapp_phone_number_id
        );

        if ($result['ok']) {
            $dm->update([
                'status' => 'submitted', // Honest state: accepted by Meta API, awaiting webhook receipt
                'provider_message_id' => $result['provider_message_id'] ?? null,
                'provider_response' => $result['response'] ?? null,
                'submitted_at' => now(),
            ]);
            AuditService::log('whatsapp.submitted', 'Submitted WhatsApp '.($isTest ? 'test ' : '')."message to {$person->full_name} ({$targetPhone})", $dm, $company?->id);

            return redirect()->route('employees.show', ['person' => $person->id, 'tab' => 'communications'])
                ->with('success', 'WhatsApp message submitted to Meta Cloud API (Status: Submitted — awaiting delivery webhook confirmation).');
        }

        $dm->update([
            'status' => 'failed',
            'failure_reason' => $result['error'] ?? 'Meta WhatsApp API rejected the request.',
            'provider_response' => $result['response'] ?? null,
            'failed_at' => now(),
        ]);

        AuditService::log('whatsapp.failed', "WhatsApp dispatch failed for {$person->full_name}: {$dm->failure_reason}", $dm, $company?->id);

        return redirect()->route('employees.show', ['person' => $person->id, 'tab' => 'communications'])
            ->withErrors(['whatsapp' => 'WhatsApp failed: '.$dm->failure_reason]);
    }

    /**
     * Send a direct SMS or SMS Test message from an employee's profile via configured SMS adapter.
     */
    public function sendSms(Request $request, Person $person, TenantContext $tenant, SmsManager $sms): RedirectResponse
    {
        $tenant->authorizePermission('communications.manage');
        $this->authorizePersonAccess($person);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:918'],
            'is_test' => ['nullable', 'boolean'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        if (! empty($data['idempotency_key']) && DirectMessage::where('idempotency_key', $data['idempotency_key'])->exists()) {
            return back()->with('status', 'This SMS was already submitted (duplicate send prevented).');
        }

        $targetPhone = $person->sms_number ?: $person->phone_primary;
        if (empty($targetPhone)) {
            return back()->withErrors(['sms' => 'This employee has no registered SMS number. Update their contact information first.']);
        }

        if (! $person->sms_opt_in) {
            return back()->withErrors(['sms' => "Cannot send SMS: {$person->full_name} has opted out of SMS communications."]);
        }

        $company = $person->primaryEmployment?->company;
        $isTest = $request->boolean('is_test');
        $smsCfg = $sms->config();

        $dm = DirectMessage::create([
            'person_id' => $person->id,
            'company_id' => $company?->id,
            'sent_by' => auth()->id(),
            'channel' => 'sms',
            'is_test' => $isTest,
            'recipient_address' => $targetPhone,
            'body' => $data['body'],
            'provider' => $smsCfg['provider'],
            'idempotency_key' => $data['idempotency_key'] ?: Str::uuid()->toString(),
            'status' => 'pending',
        ]);

        $result = $sms->send($targetPhone, $data['body']);

        if ($result['ok']) {
            $dm->update([
                'status' => 'submitted', // Honest state: accepted by SMS gateway, not yet confirmed delivered
                'provider_message_id' => $result['provider_message_id'] ?? null,
                'provider_response' => $result['response'] ?? null,
                'submitted_at' => now(),
            ]);
            AuditService::log('sms.submitted', "Submitted SMS ".($isTest ? 'test ' : '')."to {$person->full_name} ({$targetPhone}) via {$smsCfg['provider']}", $dm, $company?->id);

            return redirect()->route('employees.show', ['person' => $person->id, 'tab' => 'communications'])
                ->with('success', 'SMS submitted to gateway (Status: Submitted — awaiting provider delivery receipt).');
        }

        $dm->update([
            'status' => 'failed',
            'failure_reason' => $result['error'] ?? 'SMS provider rejected the request.',
            'provider_response' => $result['response'] ?? null,
            'failed_at' => now(),
        ]);

        AuditService::log('sms.failed', "SMS dispatch failed for {$person->full_name}: {$dm->failure_reason}", $dm, $company?->id);

        return redirect()->route('employees.show', ['person' => $person->id, 'tab' => 'communications'])
            ->withErrors(['sms' => 'SMS failed: '.$dm->failure_reason]);
    }

    public function deactivate(Person $person, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('employees.manage');
        $this->authorizePersonAccess($person);

        $person->employments()->whereIn('employment_status', ['active', 'probation', 'on_leave', 'suspended'])->update([
            'employment_status' => 'exited',
            'end_date' => now()->toDateString(),
            'exit_reason' => 'Deactivated by administrator',
        ]);

        $person->update([
            'retention_until' => now()->addYears((int) config('teamhub.retention_years', 3))->toDateString(),
        ]);

        if ($person->user) {
            $person->user->update(['status' => 'deactivated']);
        }

        AuditService::log('employee.deactivated', "Deactivated staff record {$person->full_name} ({$person->staff_reference})", $person);

        return redirect()->route('employees.show', $person->id)
            ->with('success', "{$person->full_name} has been deactivated. Any linked portal login has been disabled.");
    }

    public function addAssignment(Request $request, Person $person, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('employees.manage');
        $this->authorizePersonAccess($person);

        $data = $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'staff_id' => ['nullable', 'string', 'max:32'],
            'job_title' => ['required', 'string', 'max:140'],
            'employment_type' => ['required', 'in:full_time,part_time,contract,intern'],
            'employment_status' => ['required', 'in:active,probation,on_leave'],
            'work_location' => ['nullable', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
        ]);

        $company = Company::findOrFail((int) $data['company_id']);
        $tenant->authorizeCompany($company->id);
        $staffId = ! empty($data['staff_id']) ? strtoupper(trim($data['staff_id'])) : $this->generateStaffId($company);

        $emp = Employment::create([
            'person_id' => $person->id,
            'company_id' => $company->id,
            'department_id' => ! empty($data['department_id']) ? (int) $data['department_id'] : null,
            'staff_id' => $staffId,
            'job_title' => trim($data['job_title']),
            'employment_type' => $data['employment_type'],
            'employment_status' => $data['employment_status'],
            'work_location' => $data['work_location'] ?? null,
            'start_date' => $data['start_date'],
            'is_primary' => false,
            'onboarding_status' => 'completed',
        ]);

        EmploymentMovement::create([
            'person_id' => $person->id,
            'employment_id' => $emp->id,
            'to_company_id' => $emp->company_id,
            'to_department_id' => $emp->department_id,
            'movement_type' => 'company_assignment',
            'new_job_title' => $emp->job_title,
            'effective_date' => $emp->start_date,
            'notes' => 'Additional company assignment linked to central profile',
            'created_by' => auth()->id(),
        ]);

        AuditService::log('employee.company_assigned', "Assigned {$person->full_name} to {$company->name} as {$emp->job_title}", $person, $company->id);

        return redirect()->route('employees.show', ['person' => $person->id, 'tab' => 'employment'])
            ->with('success', "Assigned {$person->full_name} to {$company->name} under the same central profile.");
    }

    public function transfer(Request $request, Person $person, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('employees.manage');
        $this->authorizePersonAccess($person);

        $data = $request->validate([
            'employment_id' => ['required', 'exists:employments,id'],
            'to_company_id' => ['required', 'exists:companies,id'],
            'to_department_id' => ['nullable', 'exists:departments,id'],
            'new_job_title' => ['required', 'string', 'max:140'],
            'effective_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $tenant->authorizeCompany((int) $data['to_company_id']);
        $emp = Employment::where('person_id', $person->id)->findOrFail($data['employment_id']);

        $fromCo = $emp->company_id;
        $fromDept = $emp->department_id;
        $prevTitle = $emp->job_title;

        $emp->update([
            'company_id' => (int) $data['to_company_id'],
            'department_id' => ! empty($data['to_department_id']) ? (int) $data['to_department_id'] : null,
            'job_title' => trim($data['new_job_title']),
        ]);

        EmploymentMovement::create([
            'person_id' => $person->id,
            'employment_id' => $emp->id,
            'from_company_id' => $fromCo,
            'to_company_id' => $emp->company_id,
            'from_department_id' => $fromDept,
            'to_department_id' => $emp->department_id,
            'movement_type' => $fromCo === $emp->company_id ? 'promotion' : 'transfer',
            'previous_job_title' => $prevTitle,
            'new_job_title' => $emp->job_title,
            'effective_date' => $data['effective_date'],
            'notes' => $data['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        AuditService::log('employee.transferred', "Transferred {$person->full_name} to {$emp->job_title}", $person, $emp->company_id);

        return redirect()->route('employees.show', ['person' => $person->id, 'tab' => 'employment'])
            ->with('success', 'Employee assignment updated.');
    }

    public function requestProfileChange(Request $request, Person $person): RedirectResponse
    {
        $user = auth()->user();
        if ((int) $user->person_id !== (int) $person->id && ! $user->hasPermission('employees.manage')) {
            abort(403);
        }

        $data = $request->validate([
            'phone_primary' => ['nullable', 'string', 'max:40'],
            'personal_email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:400'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'reason' => ['required', 'string', 'max:400'],
        ]);

        $changes = array_filter([
            'phone_primary' => $data['phone_primary'] ?? null,
            'personal_email' => $data['personal_email'] ?? null,
            'address' => $data['address'] ?? null,
            'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
        ]);

        if (empty($changes)) {
            return back()->withErrors(['reason' => 'Please enter at least one field to update.']);
        }

        $primaryCoId = $person->primaryEmployment?->company_id ?: Company::value('id');

        ProfileChangeRequest::create([
            'person_id' => $person->id,
            'company_id' => $primaryCoId,
            'requested_by' => $user->id,
            'requested_changes' => $changes,
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Profile update request submitted for approval.');
    }

    public function reviewProfileChange(Request $request, ProfileChangeRequest $changeRequest, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('employees.manage', $changeRequest->company_id);
        $tenant->authorizeCompany($changeRequest->company_id);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_notes' => ['nullable', 'string', 'max:400'],
        ]);

        $changeRequest->update([
            'status' => $data['decision'],
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_notes' => $data['review_notes'] ?? null,
        ]);

        if ($data['decision'] === 'approved') {
            $allowedFields = ['phone_primary', 'personal_email', 'address', 'emergency_contact_name', 'emergency_contact_phone'];
            $updates = array_intersect_key($changeRequest->requested_changes ?? [], array_flip($allowedFields));
            $changeRequest->person->update($updates);
        }

        return back()->with('success', "Profile update request marked as {$data['decision']}.");
    }

    public function bulkImport(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('employees.manage');
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:4096'],
            'company_id' => ['required', 'exists:companies,id'],
        ]);

        $companyId = (int) $request->input('company_id');
        $tenant->authorizeCompany($companyId);
        $company = Company::findOrFail($companyId);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (! $header) {
            return back()->withErrors(['csv_file' => 'CSV file is empty.']);
        }
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        $imported = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 2) {
                continue;
            }
            $assoc = array_combine(array_slice($header, 0, count($row)), array_slice($row, 0, count($header)));
            if (empty($assoc['first_name']) || empty($assoc['last_name'])) {
                continue;
            }

            $nextId = ((int) Person::max('id')) + 1;
            $ref = 'TH-'.now()->format('Y').'-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
            $phone = trim($assoc['phone'] ?? '');
            $person = Person::create([
                'staff_reference' => $ref,
                'first_name' => trim($assoc['first_name']),
                'last_name' => trim($assoc['last_name']),
                'work_email' => trim($assoc['email'] ?? '') ?: null,
                'phone_primary' => $phone ?: null,
                'whatsapp_number' => trim($assoc['whatsapp_number'] ?? $phone) ?: null,
                'sms_number' => trim($assoc['sms_number'] ?? $phone) ?: null,
                'sms_opt_in' => true,
                'email_opt_in' => true,
                'is_demo' => false,
            ]);

            $deptId = null;
            if (! empty($assoc['department'])) {
                $dept = Department::firstOrCreate(
                    ['company_id' => $company->id, 'name' => trim($assoc['department'])],
                    ['status' => 'active']
                );
                $deptId = $dept->id;
            }

            Employment::create([
                'person_id' => $person->id,
                'company_id' => $company->id,
                'department_id' => $deptId,
                'staff_id' => ! empty($assoc['staff_id']) ? strtoupper(trim($assoc['staff_id'])) : $this->generateStaffId($company),
                'job_title' => trim($assoc['job_title'] ?? 'Staff'),
                'employment_type' => 'full_time',
                'employment_status' => 'active',
                'start_date' => ! empty($assoc['start_date']) ? $assoc['start_date'] : now()->toDateString(),
                'is_primary' => true,
            ]);
            $imported++;
        }
        fclose($handle);

        AuditService::log('employee.bulk_import', "Bulk imported {$imported} employee(s) into {$company->name}", $company, $company->id);

        return back()->with('success', "Successfully imported {$imported} employee record(s) into {$company->name}.");
    }

    public function exportDirectory(TenantContext $tenant, ReportExportService $exporter): StreamedResponse
    {
        $tenant->authorizePermission('employees.view');
        $companyIds = $tenant->effectiveCompanyIds();

        $employments = Employment::with(['person', 'company', 'department'])
            ->whereHas('person', fn ($p) => $p->where('is_anonymized', false))
            ->when($companyIds !== null, fn ($q) => $q->whereIn('company_id', $companyIds))
            ->get();

        $headers = ['Staff Ref', 'Staff ID', 'Full Name', 'Company', 'Department', 'Job Title', 'Status', 'Phone', 'WhatsApp', 'SMS', 'Work Email', 'Start Date'];
        $rows = $employments->map(fn (Employment $e) => [
            $e->person?->staff_reference,
            $e->staff_id,
            $e->person?->full_name,
            $e->company?->name,
            $e->department?->name ?? '—',
            $e->job_title,
            ucfirst(str_replace('_', ' ', $e->employment_status)),
            $e->person?->phone_primary ?? '—',
            $e->person?->whatsapp_number ?? '—',
            $e->person?->sms_number ?? '—',
            $e->person?->work_email ?? '—',
            $e->start_date?->format('Y-m-d'),
        ])->all();

        AuditService::log('employee.directory_exported', 'Exported staff directory CSV ('.count($rows).' records)');

        return $exporter->exportCsv('teamhub_staff_directory_'.now()->format('Ymd'), $headers, $rows);
    }

    public function photo(Person $person): BinaryFileResponse
    {
        if (! $person->photo_path || ! Storage::disk('local')->exists($person->photo_path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($person->photo_path));
    }

    private function authorizePersonAccess(Person $person): void
    {
        $allowed = auth()->user()->accessibleCompanyIds();
        if ($allowed === null) {
            return;
        }
        $personCompanyIds = $person->employments()->pluck('company_id')->all();
        if (! empty($personCompanyIds) && empty(array_intersect($personCompanyIds, $allowed))) {
            abort(403, 'You do not have permission to manage staff belonging to another company.');
        }
    }

    private function generateStaffId(Company $company): string
    {
        $num = Employment::where('company_id', $company->id)->count() + 1;
        $candidate = $company->code.'-'.str_pad((string) $num, 3, '0', STR_PAD_LEFT);
        while (Employment::where('company_id', $company->id)->where('staff_id', $candidate)->exists()) {
            $num++;
            $candidate = $company->code.'-'.str_pad((string) $num, 3, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }
}
