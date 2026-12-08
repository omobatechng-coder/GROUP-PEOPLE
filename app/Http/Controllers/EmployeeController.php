<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Department;
use App\Models\Document;
use App\Models\Employment;
use App\Models\EmploymentMovement;
use App\Models\LeaveBalance;
use App\Models\OnboardingTask;
use App\Models\Person;
use App\Models\ProfileChangeRequest;
use App\Models\Role;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\AuditService;
use App\Services\ReportExportService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

        // Enforce server-side company & department scope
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

        // Search by name, Staff ID, Staff ref, email, phone
        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($w) use ($search) {
                $w->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('preferred_name', 'like', "%{$search}%")
                    ->orWhere('staff_reference', 'like', "%{$search}%")
                    ->orWhere('work_email', 'like', "%{$search}%")
                    ->orWhere('phone_primary', 'like', "%{$search}%")
                    ->orWhereHas('employments', fn ($e) => $e->where('staff_id', 'like', "%{$search}%")->orWhere('job_title', 'like', "%{$search}%"));
            });
        }

        // Filters: company, department, status, employment_type, job_title, location, hired_from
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
        if ($filterType = $request->input('employment_type')) {
            $query->whereHas('employments', fn ($e) => $e->where('employment_type', $filterType));
        }
        if ($filterTitle = trim((string) $request->input('job_title'))) {
            $query->whereHas('employments', fn ($e) => $e->where('job_title', 'like', "%{$filterTitle}%"));
        }
        if ($filterLoc = trim((string) $request->input('location'))) {
            $query->whereHas('employments', fn ($e) => $e->where('work_location', 'like', "%{$filterLoc}%"));
        }
        if ($filterHired = $request->input('hired_from')) {
            $query->whereHas('employments', fn ($e) => $e->where('start_date', '>=', $filterHired));
        }

        $people = $query->orderBy('last_name')->orderBy('first_name')->paginate(15)->withQueryString();

        $companies = $tenant->accessibleCompanies();
        $departments = Department::with('company')
            ->when($companyIds !== null, fn ($q) => $q->whereIn('company_id', $companyIds))
            ->when($deptIds !== null, fn ($q) => $q->whereIn('id', $deptIds))
            ->orderBy('name')
            ->get();

        return view('employees.index', compact('people', 'companies', 'departments'));
    }

    public function create(TenantContext $tenant): View
    {
        $tenant->authorizePermission('employees.manage');

        $companies = $tenant->accessibleCompanies();
        $departments = Department::whereIn('company_id', $companies->pluck('id'))->orderBy('name')->get();
        $roles = Role::orderBy('id')->get();
        $nextRef = 'TH-'.now()->format('Y').'-'.str_pad((string) (Person::count() + 1), 4, '0', STR_PAD_LEFT);

        return view('employees.create', compact('companies', 'departments', 'roles', 'nextRef'));
    }

    public function store(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('employees.manage');

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'preferred_name' => ['nullable', 'string', 'max:80'],
            'gender' => ['nullable', 'string', 'max:24'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'marital_status' => ['nullable', 'string', 'max:32'],
            'nationality' => ['nullable', 'string', 'max:64'],
            'state_of_origin' => ['nullable', 'string', 'max:64'],
            'national_id_number' => ['nullable', 'string', 'max:64'],
            'nitf_number' => ['nullable', 'string', 'max:64'],
            'work_email' => ['nullable', 'email', 'max:160'],
            'personal_email' => ['nullable', 'email', 'max:160'],
            'phone_primary' => ['required', 'string', 'max:40'],
            'phone_secondary' => ['nullable', 'string', 'max:40'],
            'whatsapp_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:400'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:64'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'qualifications_text' => ['nullable', 'string', 'max:1000'],
            'initial_training_title' => ['nullable', 'string', 'max:160'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'employment_document' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:5120'],
            'assignments' => ['required', 'array', 'min:1'],
            'assignments.*.company_id' => ['required', 'exists:companies,id'],
            'assignments.*.department_id' => ['nullable', 'exists:departments,id'],
            'assignments.*.staff_id' => ['required', 'string', 'max:32'],
            'assignments.*.job_title' => ['required', 'string', 'max:140'],
            'assignments.*.employment_type' => ['required', 'in:full_time,part_time,contract,intern'],
            'assignments.*.employment_status' => ['required', 'in:active,probation,on_leave,suspended,exited'],
            'assignments.*.work_location' => ['nullable', 'string', 'max:120'],
            'assignments.*.start_date' => ['required', 'date'],
            'grant_portal_access' => ['nullable', 'boolean'],
            'portal_role_id' => ['nullable', 'exists:roles,id'],
        ]);

        foreach ($data['assignments'] as $asgn) {
            $tenant->authorizeCompany((int) $asgn['company_id']);
        }

        $person = DB::transaction(function () use ($request, $data) {
            $photoPath = null;
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store('photos', 'local');
            }

            $quals = array_values(array_filter(array_map('trim', explode("\n", (string) ($data['qualifications_text'] ?? '')))));
            $ref = 'TH-'.now()->format('Y').'-'.str_pad((string) (Person::max('id') + 1), 4, '0', STR_PAD_LEFT);

            $person = Person::create([
                'staff_reference' => $ref,
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
                'preferred_name' => $data['preferred_name'] ?? null,
                'gender' => $data['gender'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'marital_status' => $data['marital_status'] ?? null,
                'nationality' => $data['nationality'] ?? 'Nigerian',
                'state_of_origin' => $data['state_of_origin'] ?? null,
                'national_id_number' => $data['national_id_number'] ?? null,
                'nitf_number' => $data['nitf_number'] ?? null,
                'photo_path' => $photoPath,
                'work_email' => $data['work_email'] ?? null,
                'personal_email' => $data['personal_email'] ?? null,
                'phone_primary' => $data['phone_primary'],
                'phone_secondary' => $data['phone_secondary'] ?? null,
                'whatsapp_number' => $data['whatsapp_number'] ?? $data['phone_primary'],
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                'emergency_contact_relationship' => $data['emergency_contact_relationship'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                'qualifications' => $quals,
                'whatsapp_opt_in' => $request->boolean('whatsapp_opt_in'),
                'whatsapp_opt_in_at' => $request->boolean('whatsapp_opt_in') ? now() : null,
                'email_opt_in' => $request->boolean('email_opt_in', true),
                'email_opt_in_at' => $request->boolean('email_opt_in', true) ? now() : null,
                'privacy_notice_accepted_at' => $request->boolean('privacy_notice_accepted', true) ? now() : null,
            ]);

            $primaryCompanyId = null;
            foreach ($data['assignments'] as $idx => $asgn) {
                if ($idx === 0) {
                    $primaryCompanyId = (int) $asgn['company_id'];
                }

                $emp = Employment::create([
                    'person_id' => $person->id,
                    'company_id' => (int) $asgn['company_id'],
                    'department_id' => $asgn['department_id'] ?: null,
                    'staff_id' => strtoupper($asgn['staff_id']),
                    'job_title' => $asgn['job_title'],
                    'employment_type' => $asgn['employment_type'],
                    'employment_status' => $asgn['employment_status'],
                    'work_location' => $asgn['work_location'] ?? null,
                    'start_date' => $asgn['start_date'],
                    'is_primary' => $idx === 0,
                    'onboarding_status' => 'in_progress',
                ]);

                EmploymentMovement::create([
                    'person_id' => $person->id,
                    'employment_id' => $emp->id,
                    'to_company_id' => $emp->company_id,
                    'to_department_id' => $emp->department_id,
                    'movement_type' => $idx === 0 ? 'hire' : 'company_assignment',
                    'new_job_title' => $emp->job_title,
                    'effective_date' => $emp->start_date,
                    'notes' => $idx === 0 ? 'New employee registration' : 'Multi-company assignment created at onboarding',
                    'created_by' => auth()->id(),
                ]);

                // Auto-create leave balance & onboarding tasks for primary employment
                if ($idx === 0) {
                    LeaveBalance::firstOrCreate(
                        ['person_id' => $person->id, 'company_id' => $emp->company_id, 'year' => (int) now()->format('Y'), 'leave_type' => 'annual'],
                        ['entitled_days' => 20, 'used_days' => 0]
                    );
                    LeaveBalance::firstOrCreate(
                        ['person_id' => $person->id, 'company_id' => $emp->company_id, 'year' => (int) now()->format('Y'), 'leave_type' => 'sick'],
                        ['entitled_days' => 10, 'used_days' => 0]
                    );

                    foreach ([
                        ['Collect signed employment letter & NDA', 'HR'],
                        ['Verify NIN, NITF & qualifications', 'Compliance'],
                        ['Confirm NDPA Employee Privacy Notice & comms opt-in', 'Compliance'],
                        ['Department induction & safety orientation', 'Orientation'],
                    ] as $tIdx => [$tTitle, $tCat]) {
                        OnboardingTask::create([
                            'employment_id' => $emp->id,
                            'company_id' => $emp->company_id,
                            'title' => $tTitle,
                            'category' => $tCat,
                            'due_date' => now()->addDays(($tIdx + 1) * 4)->toDateString(),
                            'status' => 'pending',
                        ]);
                    }
                }
            }

            // Optional employment document upload (stored privately!)
            if ($request->hasFile('employment_document')) {
                $file = $request->file('employment_document');
                $stored = $file->store('documents', 'local');
                Document::create([
                    'person_id' => $person->id,
                    'company_id' => $primaryCompanyId,
                    'category' => 'contract',
                    'title' => 'Employment Document — '.$person->full_name,
                    'file_path' => $stored,
                    'original_filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                    'file_size' => $file->getSize() ?: 0,
                    'is_confidential' => true,
                    'uploaded_by' => auth()->id(),
                ]);
            }

            // Optional initial training assignment
            if (! empty($data['initial_training_title'])) {
                TrainingRecord::create([
                    'person_id' => $person->id,
                    'company_id' => $primaryCompanyId,
                    'title' => $data['initial_training_title'],
                    'category' => 'Onboarding',
                    'assigned_date' => now()->toDateString(),
                    'due_date' => now()->addDays(21)->toDateString(),
                    'status' => 'assigned',
                ]);
            }

            // Optional Portal Account Invitation (only selected employees get logins!)
            if ($request->boolean('grant_portal_access') && ! empty($data['work_email'])) {
                if (! User::where('email', $data['work_email'])->exists()) {
                    $portalUser = User::create([
                        'person_id' => $person->id,
                        'name' => $person->full_name,
                        'email' => $data['work_email'],
                        'password' => Hash::make(Str::random(24)),
                        'status' => 'invited',
                        'invitation_token' => Str::random(48),
                        'invitation_expires_at' => now()->addDays(7),
                    ]);

                    $roleId = ! empty($data['portal_role_id']) ? (int) $data['portal_role_id'] : Role::where('slug', 'employee')->value('id');
                    if ($roleId) {
                        UserRoleAssignment::create([
                            'user_id' => $portalUser->id,
                            'role_id' => $roleId,
                            'company_id' => $primaryCompanyId,
                        ]);
                    }
                }
            }

            return $person;
        });

        AuditService::log('employee.created', "Registered employee {$person->full_name} ({$person->staff_reference}) with ".count($data['assignments']).' company assignment(s)', $person);

        return redirect()->route('employees.show', $person->id)
            ->with('success', "{$person->full_name} has been registered in the central staff database.");
    }

    public function show(Person $person, Request $request, TenantContext $tenant): View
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
            'employments.onboardingTasks',
            'documents.company',
            'trainingRecords.company',
            'leaveRequests.company',
            'leaveBalances.company',
            'performanceReviews.cycle',
            'performanceReviews.reviewer',
            'messageRecipients.message',
            'movements.fromCompany',
            'movements.toCompany',
            'movements.toDepartment',
            'celebrations.company',
            'recognitions.company',
            'profileChangeRequests',
            'user.roleAssignments.role',
        ]);

        $canViewSensitive = $isSelf || $user->hasPermission('employees.view_sensitive');
        $activeTab = $request->input('tab', 'overview');
        $companies = $tenant->accessibleCompanies();
        $departments = Department::whereIn('company_id', $companies->pluck('id'))->orderBy('name')->get();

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
            'activityLogs'
        ));
    }

    public function edit(Person $person, TenantContext $tenant): View
    {
        $tenant->authorizePermission('employees.manage');
        $personCompanyIds = $person->employments()->pluck('company_id')->all();
        $allowed = auth()->user()->accessibleCompanyIds();
        if ($allowed !== null && empty(array_intersect($personCompanyIds, $allowed))) {
            abort(403);
        }

        return view('employees.edit', compact('person'));
    }

    public function update(Request $request, Person $person, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('employees.manage');

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'preferred_name' => ['nullable', 'string', 'max:80'],
            'gender' => ['nullable', 'string', 'max:24'],
            'date_of_birth' => ['nullable', 'date'],
            'marital_status' => ['nullable', 'string', 'max:32'],
            'state_of_origin' => ['nullable', 'string', 'max:64'],
            'national_id_number' => ['nullable', 'string', 'max:64'],
            'nitf_number' => ['nullable', 'string', 'max:64'],
            'work_email' => ['nullable', 'email', 'max:160'],
            'personal_email' => ['nullable', 'email', 'max:160'],
            'phone_primary' => ['required', 'string', 'max:40'],
            'whatsapp_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:400'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:64'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'qualifications_text' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        if ($request->hasFile('photo')) {
            $person->photo_path = $request->file('photo')->store('photos', 'local');
        }

        $quals = array_values(array_filter(array_map('trim', explode("\n", (string) ($data['qualifications_text'] ?? '')))));
        $waOpt = $request->boolean('whatsapp_opt_in');
        $emailOpt = $request->boolean('email_opt_in', true);

        $person->fill([
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'last_name' => $data['last_name'],
            'preferred_name' => $data['preferred_name'] ?? null,
            'gender' => $data['gender'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? $person->date_of_birth,
            'marital_status' => $data['marital_status'] ?? null,
            'state_of_origin' => $data['state_of_origin'] ?? null,
            'national_id_number' => $data['national_id_number'] ?? $person->national_id_number,
            'nitf_number' => $data['nitf_number'] ?? $person->nitf_number,
            'work_email' => $data['work_email'] ?? null,
            'personal_email' => $data['personal_email'] ?? null,
            'phone_primary' => $data['phone_primary'],
            'whatsapp_number' => $data['whatsapp_number'] ?? $data['phone_primary'],
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'state' => $data['state'] ?? null,
            'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
            'emergency_contact_relationship' => $data['emergency_contact_relationship'] ?? null,
            'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
            'qualifications' => $quals,
            'whatsapp_opt_in' => $waOpt,
            'whatsapp_opt_in_at' => $waOpt && ! $person->whatsapp_opt_in ? now() : $person->whatsapp_opt_in_at,
            'whatsapp_opt_out_at' => ! $waOpt && $person->whatsapp_opt_in ? now() : $person->whatsapp_opt_out_at,
            'email_opt_in' => $emailOpt,
            'email_opt_out_at' => ! $emailOpt && $person->email_opt_in ? now() : $person->email_opt_out_at,
        ])->save();

        AuditService::log('employee.updated', "Updated central profile for {$person->full_name} ({$person->staff_reference})", $person);

        return redirect()->route('employees.show', $person->id)->with('success', 'Central employee profile updated successfully.');
    }

    /**
     * Add another company assignment to an existing central Person profile (multi-company employment!).
     */
    public function addAssignment(Request $request, Person $person, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('employees.manage');

        $data = $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'staff_id' => ['required', 'string', 'max:32'],
            'job_title' => ['required', 'string', 'max:140'],
            'employment_type' => ['required', 'in:full_time,part_time,contract,intern'],
            'employment_status' => ['required', 'in:active,probation,on_leave'],
            'work_location' => ['nullable', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
        ]);

        $tenant->authorizeCompany((int) $data['company_id']);

        $emp = Employment::create([
            'person_id' => $person->id,
            'company_id' => (int) $data['company_id'],
            'department_id' => $data['department_id'] ?: null,
            'staff_id' => strtoupper($data['staff_id']),
            'job_title' => $data['job_title'],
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

        AuditService::log('employee.company_assigned', "Assigned {$person->full_name} to additional company #{$emp->company_id} as {$emp->job_title}", $person, $emp->company_id);

        return redirect()->route('employees.show', ['person' => $person->id, 'tab' => 'employment'])
            ->with('success', 'Additional company assignment created using the same central profile.');
    }

    /**
     * Transfer an existing employment record to another company / department / job title.
     */
    public function transfer(Request $request, Person $person, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('employees.manage');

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
            'department_id' => $data['to_department_id'] ?: null,
            'job_title' => $data['new_job_title'],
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
            ->with('success', 'Employee transfer / role change recorded.');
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

        AuditService::log('employee.profile_change_requested', "Submitted profile update request for {$person->full_name}", $person, $primaryCoId);

        return back()->with('success', 'Your profile update request has been submitted for HR approval.');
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

        AuditService::log('employee.profile_change_'.$data['decision'], "Profile change request #{$changeRequest->id} {$data['decision']} for {$changeRequest->person->full_name}", $changeRequest, $changeRequest->company_id);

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
            if (count($row) < 3) {
                continue;
            }
            $assoc = array_combine(array_slice($header, 0, count($row)), array_slice($row, 0, count($header)));
            if (empty($assoc['first_name']) || empty($assoc['last_name'])) {
                continue;
            }

            $ref = 'TH-'.now()->format('Y').'-'.str_pad((string) (Person::max('id') + 1), 4, '0', STR_PAD_LEFT);
            $person = Person::create([
                'staff_reference' => $ref,
                'first_name' => trim($assoc['first_name']),
                'last_name' => trim($assoc['last_name']),
                'work_email' => trim($assoc['email'] ?? '') ?: null,
                'phone_primary' => trim($assoc['phone'] ?? '+2340000000000'),
                'whatsapp_number' => trim($assoc['phone'] ?? ''),
                'email_opt_in' => true,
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
                'staff_id' => strtoupper(trim($assoc['staff_id'] ?? ($company->code.'-'.rand(100, 999)))),
                'job_title' => trim($assoc['job_title'] ?? 'Staff Member'),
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
            ->when($companyIds !== null, fn ($q) => $q->whereIn('company_id', $companyIds))
            ->get();

        // Notice: Full Date of Birth is NEVER exported in general directory (NDPA data minimisation)
        $headers = ['Staff Ref', 'Staff ID', 'Full Name', 'Company', 'Department', 'Job Title', 'Type', 'Status', 'Work Email', 'Phone', 'Start Date'];
        $rows = $employments->map(fn (Employment $e) => [
            $e->person?->staff_reference,
            $e->staff_id,
            $e->person?->full_name,
            $e->company?->name,
            $e->department?->name ?? '—',
            $e->job_title,
            ucfirst(str_replace('_', ' ', $e->employment_type)),
            ucfirst(str_replace('_', ' ', $e->employment_status)),
            $e->person?->work_email ?? '—',
            $e->person?->phone_primary ?? '—',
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
}
