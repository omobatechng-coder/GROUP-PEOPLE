<?php

namespace App\Http\Controllers;

use App\Models\Celebration;
use App\Models\Company;
use App\Models\Department;
use App\Models\Document;
use App\Models\Employment;
use App\Models\EmploymentMovement;
use App\Models\LeaveRequest;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\Person;
use App\Models\ProfileChangeRequest;
use App\Models\TrainingRecord;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(TenantContext $tenant): View|RedirectResponse
    {
        $user = auth()->user();
        if ($user->isEmployeeOnly() && $user->person_id) {
            return redirect()->route('employees.show', $user->person_id);
        }

        $today = Carbon::today('Africa/Lagos');
        $companyIds = $tenant->effectiveCompanyIds();
        $deptIds = $user->accessibleDepartmentIds();

        // Base employment query scoped by tenant + department
        $empQuery = Employment::query();
        if ($companyIds !== null) {
            $empQuery->whereIn('company_id', $companyIds);
        }
        if ($deptIds !== null) {
            $empQuery->whereIn('department_id', $deptIds);
        }

        // Core summary metrics — 100% calculated from real database records
        $totalEmployees = (clone $empQuery)->distinct('person_id')->count('person_id');
        $activeEmployees = (clone $empQuery)->whereIn('employment_status', ['active', 'probation'])->distinct('person_id')->count('person_id');
        $onLeaveCount = (clone $empQuery)->where('employment_status', 'on_leave')->distinct('person_id')->count('person_id');

        $upcomingBirthdaysQuery = Celebration::with(['person', 'company'])
            ->where('type', 'birthday')
            ->whereBetween('celebration_date', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])
            ->orderBy('celebration_date');
        $tenant->scopeQuery($upcomingBirthdaysQuery);
        $upcomingBirthdays = $upcomingBirthdaysQuery->get();
        $upcomingBirthdaysCount = $upcomingBirthdays->count();

        // Pending queues
        $pendingBirthdays = $tenant->scopeQuery(Celebration::where('approval_status', 'pending_approval'))->count();
        $pendingLeaves = $tenant->scopeQuery(LeaveRequest::where('status', 'pending'))->count();
        $pendingTrainings = $tenant->scopeQuery(TrainingRecord::where('status', 'pending_review'))->count();
        $pendingProfileChanges = $tenant->scopeQuery(ProfileChangeRequest::where('status', 'pending'))->count();
        $pendingMessages = $tenant->scopeQuery(Message::where('status', 'pending_approval'), 'company_id', true)->count();

        $pendingApprovalsCount = $pendingBirthdays + $pendingLeaves + $pendingTrainings + $pendingProfileChanges + $pendingMessages;

        $pendingAckQuery = MessageRecipient::whereNull('acknowledged_at')
            ->whereHas('message', fn ($q) => $q->where('require_acknowledgement', true)->where('status', 'sent'));
        $tenant->scopeQuery($pendingAckQuery);
        $pendingAcknowledgementsCount = $pendingAckQuery->count();

        $expiringDocumentsCount = $tenant->scopeQuery(
            Document::whereNotNull('expiry_date')
                ->whereBetween('expiry_date', [$today->toDateString(), $today->copy()->addDays(45)->toDateString()])
        )->count();

        // Company overview cards (scoped to accessible companies)
        $companies = $tenant->accessibleCompanies()->map(function (Company $co) use ($today) {
            $co->active_staff_count = Employment::where('company_id', $co->id)
                ->whereIn('employment_status', ['active', 'probation', 'on_leave'])
                ->count();
            $co->department_count = Department::where('company_id', $co->id)->where('status', 'active')->count();
            $co->upcoming_birthdays_count = Celebration::where('company_id', $co->id)
                ->where('type', 'birthday')
                ->whereBetween('celebration_date', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])
                ->count();
            $co->pending_hr_count = LeaveRequest::where('company_id', $co->id)->where('status', 'pending')->count()
                + Celebration::where('company_id', $co->id)->where('approval_status', 'pending_approval')->count()
                + TrainingRecord::where('company_id', $co->id)->where('status', 'pending_review')->count();

            return $co;
        });

        // Analytics datasets for Chart.js — 100% live DB queries
        $byCompanyLabels = [];
        $byCompanyValues = [];
        $byCompanyColors = [];
        foreach ($companies as $co) {
            $byCompanyLabels[] = $co->short_name;
            $byCompanyValues[] = $co->active_staff_count;
            $byCompanyColors[] = $co->primary_color ?: '#1E4E8C';
        }

        $deptRows = Department::with('company')
            ->when($companyIds !== null, fn ($q) => $q->whereIn('company_id', $companyIds))
            ->when($deptIds !== null, fn ($q) => $q->whereIn('id', $deptIds))
            ->withCount(['employments as active_count' => fn ($q) => $q->whereIn('employment_status', ['active', 'probation', 'on_leave'])])
            ->orderByDesc('active_count')
            ->limit(8)
            ->get();

        $statusCounts = [
            'Active' => (clone $empQuery)->where('employment_status', 'active')->count(),
            'Probation' => (clone $empQuery)->where('employment_status', 'probation')->count(),
            'On Leave' => (clone $empQuery)->where('employment_status', 'on_leave')->count(),
            'Suspended' => (clone $empQuery)->where('employment_status', 'suspended')->count(),
            'Exited' => (clone $empQuery)->where('employment_status', 'exited')->count(),
        ];

        // Joining trend (last 6 years or quarters depending on data spread — group by year)
        $trendLabels = [];
        $trendValues = [];
        for ($y = (int) $today->format('Y') - 5; $y <= (int) $today->format('Y'); $y++) {
            $trendLabels[] = (string) $y;
            $trendValues[] = (clone $empQuery)->whereYear('start_date', $y)->count();
        }

        // Recent Staff Movements
        $movementsQuery = EmploymentMovement::with(['person', 'fromCompany', 'toCompany', 'toDepartment'])
            ->latest('effective_date')
            ->limit(6);
        if ($companyIds !== null) {
            $movementsQuery->where(function ($q) use ($companyIds) {
                $q->whereIn('to_company_id', $companyIds)->orWhereIn('from_company_id', $companyIds);
            });
        }
        $recentMovements = $movementsQuery->get();

        // Greeting based on WAT hour
        $hour = (int) Carbon::now('Africa/Lagos')->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        return view('dashboard.index', [
            'greeting' => $greeting,
            'today' => $today,
            'metrics' => [
                'totalEmployees' => $totalEmployees,
                'activeEmployees' => $activeEmployees,
                'onLeaveCount' => $onLeaveCount,
                'upcomingBirthdaysCount' => $upcomingBirthdaysCount,
                'pendingApprovalsCount' => $pendingApprovalsCount,
                'pendingAcknowledgementsCount' => $pendingAcknowledgementsCount,
            ],
            'pendingBreakdown' => [
                'birthdays' => $pendingBirthdays,
                'leaves' => $pendingLeaves,
                'trainings' => $pendingTrainings,
                'profileChanges' => $pendingProfileChanges,
                'messages' => $pendingMessages,
                'acknowledgements' => $pendingAcknowledgementsCount,
                'expiringDocuments' => $expiringDocumentsCount,
            ],
            'companies' => $companies,
            'upcomingBirthdays' => $upcomingBirthdays->take(6),
            'recentMovements' => $recentMovements,
            'charts' => [
                'byCompany' => ['labels' => $byCompanyLabels, 'values' => $byCompanyValues, 'colors' => $byCompanyColors],
                'byDepartment' => [
                    'labels' => $deptRows->pluck('name')->values()->all(),
                    'values' => $deptRows->pluck('active_count')->values()->all(),
                ],
                'byStatus' => [
                    'labels' => array_keys($statusCounts),
                    'values' => array_values($statusCounts),
                ],
                'joiningTrend' => [
                    'labels' => $trendLabels,
                    'values' => $trendValues,
                ],
            ],
        ]);
    }

    public function switchCompany(Request $request, TenantContext $tenant): RedirectResponse
    {
        $companyId = $request->input('company_id');
        if ($companyId === '' || $companyId === null || $companyId === 'all') {
            if (! auth()->user()->isGroupScoped()) {
                abort(403, 'Only group-level administrators can view all companies simultaneously.');
            }
            session()->forget('active_company_id');

            return back()->with('success', 'Switched context to All Group Companies.');
        }

        $companyId = (int) $companyId;
        $tenant->authorizeCompany($companyId);
        $company = Company::findOrFail($companyId);
        session(['active_company_id' => $company->id]);

        return back()->with('success', "Active company context set to {$company->name}.");
    }

    public function globalSearch(Request $request, TenantContext $tenant): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $companyIds = $tenant->effectiveCompanyIds();
        $deptIds = auth()->user()->accessibleDepartmentIds();
        $results = [];

        // Search employees
        $peopleQuery = Person::with('primaryEmployment.company')
            ->where(function ($w) use ($q) {
                $w->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('staff_reference', 'like', "%{$q}%")
                    ->orWhere('work_email', 'like', "%{$q}%")
                    ->orWhere('phone_primary', 'like', "%{$q}%");
            });

        if (auth()->user()->isEmployeeOnly()) {
            $peopleQuery->where('id', auth()->user()->person_id);
        } elseif ($companyIds !== null || $deptIds !== null) {
            $peopleQuery->whereHas('employments', function ($e) use ($companyIds, $deptIds) {
                if ($companyIds !== null) {
                    $e->whereIn('company_id', $companyIds);
                }
                if ($deptIds !== null) {
                    $e->whereIn('department_id', $deptIds);
                }
            });
        }

        foreach ($peopleQuery->limit(6)->get() as $person) {
            $results[] = [
                'type' => 'Employee',
                'title' => $person->full_name,
                'subtitle' => ($person->primaryEmployment?->job_title ?? 'Staff').' · '.($person->primaryEmployment?->company?->short_name ?? 'TEAMHUB'),
                'url' => route('employees.show', $person->id),
            ];
        }

        // Search companies
        foreach ($tenant->accessibleCompanies()->filter(fn ($c) => stripos($c->name, $q) !== false || stripos($c->short_name, $q) !== false)->take(3) as $co) {
            $results[] = [
                'type' => 'Company',
                'title' => $co->name,
                'subtitle' => $co->code.' · '.$co->status,
                'url' => route('companies.show', $co->id),
            ];
        }

        // Search announcements
        $msgQuery = Message::where('subject', 'like', "%{$q}%");
        $tenant->scopeQuery($msgQuery, 'company_id', true);
        foreach ($msgQuery->latest()->limit(3)->get() as $msg) {
            $results[] = [
                'type' => 'Communication',
                'title' => $msg->subject,
                'subtitle' => ucfirst(str_replace('_', ' ', $msg->status)),
                'url' => route('communications.index'),
            ];
        }

        return response()->json(['results' => $results]);
    }
}
