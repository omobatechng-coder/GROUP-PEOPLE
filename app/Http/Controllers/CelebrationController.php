<?php

namespace App\Http\Controllers;

use App\Models\Celebration;
use App\Models\Company;
use App\Models\Person;
use App\Services\AuditService;
use App\Services\BirthdayService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CelebrationController extends Controller
{
    public function index(Request $request, TenantContext $tenant): View
    {
        $tenant->authorizePermission('celebrations.view');
        $today = Carbon::today('Africa/Lagos');

        $base = Celebration::with(['person.primaryEmployment.department', 'company', 'approver']);
        $tenant->scopeQuery($base);

        $birthdaysBase = (clone $base)->where('type', 'birthday');

        $todayBirthdays = (clone $birthdaysBase)->whereDate('celebration_date', $today->toDateString())->get();
        $thisWeekBirthdays = (clone $birthdaysBase)->whereBetween('celebration_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])->orderBy('celebration_date')->get();
        $thisMonthBirthdays = (clone $birthdaysBase)->whereBetween('celebration_date', [$today->toDateString(), $today->copy()->addDays(31)->toDateString()])->orderBy('celebration_date')->get();

        $counts = [
            'today' => $todayBirthdays->count(),
            'week' => $thisWeekBirthdays->count(),
            'month' => $thisMonthBirthdays->count(),
            'pending' => (clone $base)->where('approval_status', 'pending_approval')->count(),
            'scheduled' => (clone $base)->where('approval_status', 'approved')->where('whatsapp_status', 'not_queued')->where('email_status', 'not_queued')->count(),
            'delivered' => (clone $base)->where(fn ($q) => $q->whereIn('whatsapp_status', ['sent', 'delivered'])->orWhereIn('email_status', ['sent', 'delivered']))->count(),
            'failed' => (clone $base)->where(fn ($q) => $q->where('whatsapp_status', 'failed')->orWhere('email_status', 'failed'))->count(),
        ];

        $otherCelebrations = (clone $base)
            ->where('type', '!=', 'birthday')
            ->orderByDesc('celebration_date')
            ->get();

        $allBirthdays = (clone $birthdaysBase)->orderBy('celebration_date')->get();
        $companies = $tenant->accessibleCompanies();
        $people = Person::whereHas('employments', function ($q) use ($tenant) {
            if ($ids = $tenant->effectiveCompanyIds()) {
                $q->whereIn('company_id', $ids);
            }
        })->orderBy('first_name')->get();

        return view('celebrations.index', compact(
            'todayBirthdays',
            'thisWeekBirthdays',
            'thisMonthBirthdays',
            'allBirthdays',
            'otherCelebrations',
            'counts',
            'companies',
            'people'
        ));
    }

    public function approvals(Request $request, TenantContext $tenant): View
    {
        $tenant->authorizePermission('celebrations.view');

        $query = Celebration::with(['person.primaryEmployment.department', 'company', 'approver'])
            ->orderByRaw("CASE WHEN approval_status = 'pending_approval' THEN 0 WHEN approval_status = 'draft' THEN 1 ELSE 2 END")
            ->orderBy('celebration_date');

        $tenant->scopeQuery($query);

        if ($status = $request->input('status')) {
            $query->where('approval_status', $status);
        }
        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        $celebrations = $query->paginate(15)->withQueryString();

        return view('celebrations.approvals', compact('celebrations'));
    }

    public function cardStudio(Request $request, TenantContext $tenant): View
    {
        $tenant->authorizePermission('celebrations.view');

        $companies = $tenant->accessibleCompanies();
        $celebration = null;
        if ($id = $request->input('celebration_id')) {
            $celebration = Celebration::with(['person', 'company'])->find($id);
            if ($celebration) {
                $tenant->authorizeCompany($celebration->company_id);
            }
        }

        $people = Person::with('primaryEmployment.company')
            ->whereHas('employments', function ($q) use ($tenant) {
                if ($ids = $tenant->effectiveCompanyIds()) {
                    $q->whereIn('company_id', $ids);
                }
            })
            ->orderBy('first_name')
            ->get();

        return view('celebrations.card-studio', compact('companies', 'people', 'celebration'));
    }

    public function store(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('celebrations.manage');

        $data = $request->validate([
            'person_id' => ['required', 'exists:people,id'],
            'company_id' => ['required', 'exists:companies,id'],
            'type' => ['required', 'in:birthday,work_anniversary,promotion,new_hire,retirement,recognition,achievement,farewell'],
            'celebration_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:180'],
            'message_body' => ['required', 'string', 'max:2000'],
            'template_key' => ['nullable', 'string', 'max:48'],
            'scheduled_for' => ['nullable', 'date'],
        ]);

        $tenant->authorizeCompany((int) $data['company_id']);

        $celebration = Celebration::create([
            'person_id' => $data['person_id'],
            'company_id' => $data['company_id'],
            'type' => $data['type'],
            'celebration_date' => $data['celebration_date'],
            'year' => (int) Carbon::parse($data['celebration_date'])->format('Y'),
            'title' => $data['title'],
            'message_body' => $data['message_body'],
            'template_key' => $data['template_key'] ?? 'executive_classic',
            'approval_status' => 'pending_approval',
            'scheduled_for' => $data['scheduled_for'] ?? Carbon::parse($data['celebration_date'])->setTime(8, 0),
            'created_by' => auth()->id(),
        ]);

        AuditService::log('celebration.created', "Created {$celebration->type} celebration awaiting management approval: {$celebration->title}", $celebration, $celebration->company_id);

        return redirect()->route('celebrations.approvals')->with('success', 'Celebration drafted and queued for management approval.');
    }

    public function update(Request $request, Celebration $celebration, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('celebrations.manage', $celebration->company_id);
        $tenant->authorizeCompany($celebration->company_id);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'message_body' => ['required', 'string', 'max:2000'],
            'template_key' => ['nullable', 'string', 'max:48'],
            'scheduled_for' => ['nullable', 'date'],
        ]);

        $celebration->update([
            'title' => $data['title'],
            'message_body' => $data['message_body'],
            'template_key' => $data['template_key'] ?? $celebration->template_key,
            'scheduled_for' => $data['scheduled_for'] ?? $celebration->scheduled_for,
        ]);

        AuditService::log('celebration.updated', "Updated celebration #{$celebration->id} greeting text/schedule", $celebration, $celebration->company_id);

        return back()->with('success', 'Celebration greeting updated.');
    }

    public function approve(Request $request, Celebration $celebration, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('celebrations.approve', $celebration->company_id);
        $tenant->authorizeCompany($celebration->company_id);

        $celebration->update([
            'approval_status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        AuditService::log('celebration.approved', "Management approved {$celebration->type} greeting for {$celebration->person->full_name}", $celebration, $celebration->company_id);

        return back()->with('success', "Approved greeting for {$celebration->person->full_name}. Ready for scheduled or immediate dispatch.");
    }

    public function reject(Request $request, Celebration $celebration, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('celebrations.approve', $celebration->company_id);
        $tenant->authorizeCompany($celebration->company_id);

        $data = $request->validate(['rejection_reason' => ['nullable', 'string', 'max:500']]);

        $celebration->update([
            'approval_status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => $data['rejection_reason'] ?? 'Returned for revision by management.',
        ]);

        AuditService::log('celebration.rejected', "Rejected celebration #{$celebration->id} for {$celebration->person->full_name}", $celebration, $celebration->company_id);

        return back()->with('success', 'Celebration greeting marked as rejected.');
    }

    public function dispatchNow(Celebration $celebration, TenantContext $tenant, BirthdayService $service): RedirectResponse
    {
        $tenant->authorizePermission('celebrations.approve', $celebration->company_id);
        $tenant->authorizeCompany($celebration->company_id);

        if ($celebration->approval_status !== 'approved') {
            return back()->withErrors(['celebration' => 'Blocked: Birthday and celebration messages CANNOT be dispatched without management approval.']);
        }

        $res = $service->dispatchApproved($celebration);

        $redirect = back()->with('success', "Dispatch executed — WhatsApp: {$res['whatsapp_status']} | Email: {$res['email_status']}.");
        if (! empty($res['whatsapp_direct_url'])) {
            $redirect->with('whatsapp_direct_url', $res['whatsapp_direct_url'])
                ->with('whatsapp_direct_name', $celebration->person?->full_name);
        }

        return $redirect;
    }

    public function generateDrafts(TenantContext $tenant, BirthdayService $service): RedirectResponse
    {
        $tenant->authorizePermission('celebrations.manage');
        $count = $service->generateUpcomingDrafts(45);
        AuditService::log('celebration.auto_draft', "Scanned upcoming birthdays and drafted {$count} new greeting(s) awaiting approval");

        return back()->with('success', "Birthday scan complete: {$count} new upcoming birthday draft(s) queued for management approval.");
    }
}
