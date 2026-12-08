<?php

namespace App\Http\Controllers;

use App\Models\Celebration;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employment;
use App\Services\AuditService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(TenantContext $tenant): View
    {
        $tenant->authorizePermission('companies.view');

        $companies = $tenant->accessibleCompanies()->map(function (Company $co) {
            $co->employees_count = Employment::where('company_id', $co->id)->whereIn('employment_status', ['active', 'probation', 'on_leave'])->count();
            $co->departments_count = Department::where('company_id', $co->id)->count();
            $co->birthdays_count = Celebration::where('company_id', $co->id)
                ->where('type', 'birthday')
                ->whereBetween('celebration_date', [now()->toDateString(), now()->addDays(30)->toDateString()])
                ->count();

            return $co;
        });

        return view('companies.index', compact('companies'));
    }

    public function create(TenantContext $tenant): View
    {
        $tenant->authorizePermission('companies.manage');

        return view('companies.create');
    }

    public function store(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('companies.manage');

        $data = $request->validate([
            'code' => ['required', 'string', 'max:16', 'alpha_dash', 'unique:companies,code'],
            'name' => ['required', 'string', 'max:160'],
            'short_name' => ['required', 'string', 'max:60'],
            'legal_name' => ['required', 'string', 'max:180'],
            'registration_number' => ['nullable', 'string', 'max:64'],
            'address' => ['nullable', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'primary_color' => ['required', 'string', 'max:20'],
            'secondary_color' => ['required', 'string', 'max:20'],
            'admin_name' => ['nullable', 'string', 'max:120'],
            'communication_sender_name' => ['nullable', 'string', 'max:120'],
            'communication_sender_email' => ['nullable', 'email', 'max:160'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:active,inactive'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
            'default_annual_leave_days' => ['nullable', 'integer', 'min:5', 'max:60'],
        ]);

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $fname = strtolower($data['code']).'_'.time().'.'.$request->file('logo')->extension();
            $request->file('logo')->move(public_path('images/companies'), $fname);
            $logoPath = '/images/companies/'.$fname;
        }

        $company = Company::create([
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'short_name' => strtoupper($data['short_name']),
            'legal_name' => $data['legal_name'],
            'registration_number' => $data['registration_number'] ?? null,
            'address' => $data['address'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'logo_path' => $logoPath,
            'primary_color' => $data['primary_color'],
            'secondary_color' => $data['secondary_color'],
            'admin_name' => $data['admin_name'] ?? null,
            'communication_sender_name' => $data['communication_sender_name'] ?? $data['name'],
            'communication_sender_email' => $data['communication_sender_email'] ?? $data['email'],
            'whatsapp_phone_number_id' => $data['whatsapp_phone_number_id'] ?? null,
            'status' => $data['status'],
            'settings' => [
                'birthday_auto_draft' => $request->boolean('birthday_auto_draft', true),
                'require_birthday_approval' => true,
                'default_annual_leave_days' => (int) ($data['default_annual_leave_days'] ?? 20),
            ],
        ]);

        // Seed default Administration department so staff can immediately be assigned
        Department::create([
            'company_id' => $company->id,
            'name' => 'General Administration',
            'code' => $company->code.'-ADM',
            'head_name' => $company->admin_name,
            'status' => 'active',
        ]);

        AuditService::log('company.created', "Registered new participating company: {$company->name}", $company, $company->id);

        return redirect()->route('companies.show', $company->id)->with('success', "{$company->name} has been added to TEAMHUB.");
    }

    public function show(Company $company, TenantContext $tenant): View
    {
        $tenant->authorizePermission('companies.view', $company->id);
        $tenant->authorizeCompany($company->id);

        $departments = Department::where('company_id', $company->id)
            ->withCount(['employments as staff_count' => fn ($q) => $q->whereIn('employment_status', ['active', 'probation', 'on_leave'])])
            ->orderBy('name')
            ->get();

        $employments = Employment::with(['person', 'department'])
            ->where('company_id', $company->id)
            ->orderByDesc('start_date')
            ->get();

        $upcomingBirthdays = Celebration::with('person')
            ->where('company_id', $company->id)
            ->where('type', 'birthday')
            ->whereBetween('celebration_date', [now()->toDateString(), now()->addDays(45)->toDateString()])
            ->orderBy('celebration_date')
            ->get();

        return view('companies.show', compact('company', 'departments', 'employments', 'upcomingBirthdays'));
    }

    public function edit(Company $company, TenantContext $tenant): View
    {
        $tenant->authorizePermission('companies.manage', $company->id);
        $tenant->authorizeCompany($company->id);

        return view('companies.edit', compact('company'));
    }

    public function update(Request $request, Company $company, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('companies.manage', $company->id);
        $tenant->authorizeCompany($company->id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'short_name' => ['required', 'string', 'max:60'],
            'legal_name' => ['required', 'string', 'max:180'],
            'registration_number' => ['nullable', 'string', 'max:64'],
            'address' => ['nullable', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'primary_color' => ['required', 'string', 'max:20'],
            'secondary_color' => ['required', 'string', 'max:20'],
            'admin_name' => ['nullable', 'string', 'max:120'],
            'communication_sender_name' => ['nullable', 'string', 'max:120'],
            'communication_sender_email' => ['nullable', 'email', 'max:160'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:active,inactive'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
            'default_annual_leave_days' => ['nullable', 'integer', 'min:5', 'max:60'],
        ]);

        $old = $company->only(['name', 'primary_color', 'status']);

        if ($request->hasFile('logo')) {
            $fname = strtolower($company->code).'_'.time().'.'.$request->file('logo')->extension();
            $request->file('logo')->move(public_path('images/companies'), $fname);
            $company->logo_path = '/images/companies/'.$fname;
        }

        $company->fill([
            'name' => $data['name'],
            'short_name' => strtoupper($data['short_name']),
            'legal_name' => $data['legal_name'],
            'registration_number' => $data['registration_number'] ?? null,
            'address' => $data['address'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'primary_color' => $data['primary_color'],
            'secondary_color' => $data['secondary_color'],
            'admin_name' => $data['admin_name'] ?? null,
            'communication_sender_name' => $data['communication_sender_name'] ?? $data['name'],
            'communication_sender_email' => $data['communication_sender_email'] ?? $data['email'],
            'whatsapp_phone_number_id' => $data['whatsapp_phone_number_id'] ?? null,
            'status' => $data['status'],
            'settings' => array_merge($company->settings ?? [], [
                'birthday_auto_draft' => $request->boolean('birthday_auto_draft', true),
                'require_birthday_approval' => true,
                'default_annual_leave_days' => (int) ($data['default_annual_leave_days'] ?? 20),
            ]),
        ])->save();

        AuditService::log('company.updated', "Updated company configuration for {$company->name}", $company, $company->id, $old, $company->only(['name', 'primary_color', 'status']));

        return redirect()->route('companies.show', $company->id)->with('success', 'Company profile and branding updated.');
    }

    public function storeDepartment(Request $request, Company $company, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('companies.manage', $company->id);
        $tenant->authorizeCompany($company->id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:24'],
            'head_name' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
        ]);

        $dept = Department::create([
            'company_id' => $company->id,
            'name' => $data['name'],
            'code' => strtoupper(($data['code'] ?? null) ?: ($company->code.'-'.substr(preg_replace('/[^A-Za-z]/', '', $data['name']), 0, 3))),
            'head_name' => $data['head_name'] ?? null,
            'location' => $data['location'] ?? null,
            'status' => 'active',
        ]);

        AuditService::log('department.created', "Created department {$dept->name} under {$company->name}", $dept, $company->id);

        return back()->with('success', "Department \"{$dept->name}\" added to {$company->name}.");
    }
}
